<?php

namespace App\Http\Controllers;

use App\Exports\AssetOutletExport;
use App\Models\Inventory;
use App\Models\Outlet;
use App\Models\Asset;
use App\Models\Category;
use App\Models\InventoryTransfer;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facedes\File;
use Illuminate\Validation\Rule;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Maatwebsite\Excel\Facades\Excel;
use Picqer\Barcode\BarcodeGenerator;
use Picqer\Barcode\BarcodeGeneratorSVG;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class AssetController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $outletId = $request->input('outlet_id');
        // $specialOutlet = Outlet::where('id', '!=', 22)->get();

        // Ambil seluruh outlet beserta jumlah asset dan inventory
        $outlets = Outlet::withCount(['assets', 'inventories'])
            ->where('id', '!=', 22)
            ->orderBy('name')
            ->get();

        // Ambil outlet yang dipilih
        $selectedOutlet = $outletId
            ? $outlets->firstWhere('id', $outletId)
            : null;

        // Siapkan daftar outlet yang akan ditampilkan
        $displayOutlets = $selectedOutlet
            ? collect([$selectedOutlet])
            : $outlets;

        // Query pencarian asset
        $assets = Asset::with([
            'inventory.category',
            'outlet',
        ])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('serial_number', 'like', "%{$search}%")
                        ->orWhere('asset_number', 'like', "%{$search}%");
                });
            })
            ->when($outletId, function ($query, $outletId) {
                $query->where('outlet_id', $outletId);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('inventory.assets.index', compact(
            'outlets',
            'displayOutlets',
            'selectedOutlet',
            'assets',
            'search',
            'outletId',
        ));
    }

    public function printBarcode(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|distinct|exists:assets,id',

            'width' => 'nullable|numeric|min:20|max:200',
            'height' => 'nullable|numeric|min:15|max:150',
            'gap' => 'nullable|numeric|min:0|max:20',
            'columns' => 'nullable|integer|min:1|max:6',
        ]);

        $width = $validated['width'] ?? 50;
        $height = $validated['height'] ?? 30;
        $gap = $validated['gap'] ?? 2;
        $columns = $validated['columns'] ?? 1;

        $assets = Asset::with('inventory.category')
            ->whereIn('id', $validated['ids'])
            ->get();

        $barcodeGenerator = new BarcodeGeneratorSVG();

        $labels = $assets->map(function ($asset) use ($barcodeGenerator) {
            return [
                'asset' => $asset,

                'qrCode' => QrCode::format('svg')
                    ->size(180)
                    ->margin(1)
                    ->generate((string) $asset->asset_number),

                'barcode' => $asset->asset_number
                    ? $barcodeGenerator->getBarcode(
                        (string) $asset->asset_number,
                        BarcodeGenerator::TYPE_CODE_128,
                        2,
                        55  
                    )
                    : null,
            ];
        });

        return view('inventory.assets.barcode.print', compact(
            'labels',
            'width',
            'height',
            'gap',
            'columns'
        ));
    }


    public function outlet(Outlet $outlet, Request $request)
    {
        return $this->showOutletAssets($outlet, $request, 'inventory.assets.outlet');
    }

    public function warehouse(Outlet $outlet, Request $request)
    {
        return $this->showOutletAssets($outlet, $request, 'inventory.assets.warehouse');
    }

    private function showOutletAssets(Outlet $outlet, Request $request, string $view) 
    {
        $search = $request->input('search');

        $allowedPerPage = [10, 20, 50, 100];

        $perPage = (int) $request->input('per_page', 10);

        if (!in_array($perPage, $allowedPerPage, true)) {
            $perPage = 10;
        }

        $inventories = $outlet->inventories()
            ->with('category')
            ->orderBy('device')
            ->get();
        
            
        $query = $outlet->assets()
        ->with([
            'inventory.category', 
            'images',
            'latestTransfer.fromOutlet',
            ])
            ->withCount('images');
            
        // Filter Category
        if ($request->filled('category_id')) {
            $query->whereHas('inventory', function ($q) use ($request) {
                $q->where('category_id', $request->category_id);
            });
        }

        // Filter Source Site
        if ($request->filled('source_outlet_id')) {
            $query->whereHas('latestTransfer', function ($q) use ($request) {
                $q->where('from_outlet_id', $request->source_outlet_id);
            });
        }

       $query->when($search, function ($query, $search) {
            $search = trim($search);

            $query->where(function ($q) use ($search) {

                // Search berdasarkan tabel assets
                $q->where('serial_number', 'like', "%{$search}%")
                    ->orWhere('asset_number', 'like', "%{$search}%")
                    ->orWhere('placement', 'like', "%{$search}%")

                    // Search berdasarkan tabel inventories
                    ->orWhereHas('inventory', function ($inventoryQuery) use ($search) {
                        $inventoryQuery->where(function ($q) use ($search) {
                            $q->where('device', 'like', "%{$search}%")
                                ->orWhere('brand', 'like', "%{$search}%")
                                ->orWhere('type', 'like', "%{$search}%")
                                ->orWhere('placement', 'like', "%{$search}%");
                        });
                    });

            });
        });
        $assets = $query
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
        
        $sourceOutlets = $outlet->assets()
            ->with('latestTransfer.fromOutlet')->get()
            ->pluck('latestTransfer.fromOutlet')->filter()
            ->unique('id')->sortBy('name')->values();

        $totalBulkUnits = $inventories
            ->where('is_tracked', false)
            ->sum('quantity');

        $totalInventories = $inventories->count();

        $totalIndividualAssets = $outlet->assets()->count();

        // $categories = Category::whereHas('inventories', function ($query) use ($outlet) {
        //     $query->where('outlet_id', $outlet->id);
        // })->orderBy('name')->get();

        $categoryIds = $outlet->assets()
            ->join('inventories', 'assets.inventory_id', '=', 'inventories.id')
            ->distinct()
            ->pluck('inventories.category_id');

        $categories = Category::whereIn('id', $categoryIds)
            ->orderBy('name')
            ->get();


        return view($view, compact(
            'outlet',
            'inventories',
            'assets',
            'totalBulkUnits',
            'totalIndividualAssets',
            'totalInventories',
            'search',
            'perPage',
            'categories',
            'sourceOutlets',
        ));
    }

    public function create(Outlet $outlet)
    {
        $inventories = Inventory::with('category')
            ->withCount('assets')
            ->where('is_tracked', true)
            ->where('outlet_id', $outlet->id)
            ->orderBy('device')
            ->get();

        return view('inventory.assets.create', compact('outlet', 'inventories'));
    }

    public function store (Request $request, Outlet $outlet)
    {
        $validated = $request->validate([
            'inventory_id' => 'required|exists:inventories,id',
            'serial_number' => 'nullable|string|max:150',
            'asset_number' => 'nullable|string|max:150',
            'status' => ['required', Rule::in(['Available', 'In Use', 'Repair', 'Broken', 'Lost', 'Unavailable',])],
            'placement' => 'nullable|string|max:150',
            'entry_date' => 'required|date',
            'description' => 'nullable|string|max:250',
        ]);

        $inventory = Inventory::where('id', $validated['inventory_id'])
            ->where('is_tracked', true)
            ->where('outlet_id', $outlet->id)
            ->firstOrFail();

        // Count the assets that have already been created.
        $assetCount = Asset::where('inventory_id', $inventory->id)->count();

        // Ensure the asset count does not exceed the inventory quantity.
        if ($assetCount >= $inventory->quantity) {
            return back()
                    ->withInput()
                    ->with(
                        'error', "The asset quantity for {$inventory->device} has reached the inventory quantity ({$inventory->quantity})."
                    );
        }

        // Check the serial number if provided.
        if (!empty($validated['serial_number'])) {
            $serialExists = Asset::where('serial_number', $validated['serial_number'])->exists();

            if ($serialExists) {
                return back()
                        ->withInput()
                        ->with('error', "This serial number is already assigned to another asset.");
            }
        }

        // Check the asset number if provided.
        if (!empty($validated['asset_nnumber'])) {
            $assetNumberExists = Asset::where('asset_number', $validated['asset_number'])->exists();

            if ($assetNumberExists) {
                return back()
                    ->withInput()
                    ->with('error', "This asset number is already assigned to another asset.");
            }
        }

        Asset::create([
            'inventory_id' => $inventory->id,
            'outlet_id' => $outlet->id,
            'serial_number' => $validated['serial_number'] ?? null,
            'asset_number' => $validated['asset_number'] ?? null,
            'status' => $validated['status'],
            'placement' => $validated['placement'] ?? null,
            'entry_date' => $validated['entry_date'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()
            ->route('assets.outlet', $outlet)
            ->with('success', 'Asset added successfully.');
    }

    public function show(Asset $asset)
    {
        $asset->load([
            'inventory.category',
            'outlet',
            'images.outlet',
        ]);

        return view('inventory.assets.show', compact('asset'));
    }

    public function edit(Asset $asset)
    {
        $asset->load([
            'inventory.category',
            'outlet',
        ]);
        
        return view('inventory.assets.edit', compact('asset'));
    }

    public function update(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'serial_number' => [
                'nullable',
                'string',
                'max:150',
                Rule::unique('assets', 'asset_number')->ignore($asset->id),
            ],

            'status' => [
                'required',
                Rule::in(['Available', 'In Use', 'Repair', 'Broken', 'Lost', 'Unavailable']),
            ],
            
            'placement' => [
                'nullable',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
            ],

            'asset_number' => [
                'nullable',
                'string',
                'max:150',
            ],
            'entry_date' =>[
                'required',
                'date',
            ],
        ]);

        if ($asset->status === 'Unavailable' && $validated['status'] !== 'Unavailable') {
            return back()->withInput()->with(
                'error',
                "A disposed asset cannot be changed to another status."
            );
        }

        $asset->update([
            'serial_number' => $validated['serial_number'] ?? null,
            'asset_number' => $validated['asset_number'] ?? null,
            'status' => $validated['status'],
            'placement' => $validated['placement'] ?? null,
            'entry_date' => $validated['entry_date'],
            'description' => $validated['description'] ?? null,
        ]);

        return redirect()->route('assets.outlet', $asset->outlet_id)->with('success', 'Asset updated successfully.');
    }

    public function generateAssetNumberCreate(Request $request)
    {
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'inventory_id' => ['required', 'exists:inventories,id'],
            'outlet_id' => ['required', 'exists:outlets,id'],
        ]);

        $inventory = Inventory::findOrFail($validated['inventory_id']);

        $dateCode = Carbon::parse($validated['entry_date'])->format('ymd');

        $categoryCode = str_pad(
            (string) $inventory->category_id,
            2,
            '0',
            STR_PAD_LEFT
        );

        $outletCode = str_pad(
            (string) $validated['outlet_id'],
            2,
            '0',
            STR_PAD_LEFT
        );

        $prefix = "{$dateCode}{$categoryCode}{$outletCode}";

        $lastAssetNumber = Asset::where('asset_number', 'like', "{$prefix}%")
            ->orderByDesc('asset_number')
            ->value('asset_number');

        $lastSequence = $lastAssetNumber
            ? (int) substr($lastAssetNumber, -3)
            : 0;

        if ($lastSequence >= 999) {
            return response()->json([
                'message' => 'Nomor urut Asset Number sudah mencapai batas 999.',
            ], 422);
        }

        $nextSequence = $lastSequence + 1;

        $assetNumber = $prefix . sprintf('%03d', $nextSequence);

        return response()->json([
            'asset_number' => $assetNumber,
        ]);
    }

    public function generateAssetNumber(Asset $asset)
    {
        if ($asset->asset_number && !auth()->user()->hasRole('superadmin'))
            {
                return response()->json([
                    'message' => 'The Asset Number is already available.'
                ], 403);
            }
        $asset->loadMissing('inventory');

        if (!$asset->entry_date || !$asset->inventory || !$asset->outlet_id) {
            return response()->json([
                'message' => 'Entry Date, Inventory, atau Outlet belum tersedia.',
            ], 422);
        }

        $dateCode = Carbon::parse($asset->entry_date)->format('ymd');

        $categoryCode = str_pad(
            (string) $asset->inventory->category_id,
            2,
            '0',
            STR_PAD_LEFT
        );

        $outletCode = str_pad(
            (string) $asset->outlet_id,
            2,
            '0',
            STR_PAD_LEFT
        );

        $prefix = "{$dateCode}{$categoryCode}{$outletCode}";

        $lastAssetNumber = Asset::where('asset_number', 'like', "{$prefix}%")
            ->orderByDesc('asset_number')
            ->value('asset_number');

        $lastSequence = $lastAssetNumber
            ? (int) substr($lastAssetNumber, -3)
            : 0;

        if ($lastSequence >= 999) {
            return response()->json([
                'message' => 'Nomor urut Asset Number sudah mencapai batas 999.',
            ], 422);
        }

        $nextSequence = $lastSequence + 1;

        $assetNumber = $prefix . sprintf('%03d', $nextSequence);

        return response()->json([
            'asset_number' => $assetNumber,
        ]);
    }

    public function exportOutlet(Outlet $outlet, Request $request)
    {
        $filters = $request->only([
            'category_id',
            'source_outlet_id',
            'search',
        ]);

        $filename = 'Asset-' .
            str_replace(' ', '-', $outlet->name) .
            '-' . now()->format('Ymd-His') .
            '.xlsx';

        return Excel::download(
            new AssetOutletExport($outlet->id, $filters),
            $filename
        );
    }

    public function exportOutletPdf(Outlet $outlet, Request $request) 
    {
        $filters = $request->only([
            'category_id',
            'source_outlet_id',
            'search',
        ]);

        $export = new AssetOutletExport(
            $outlet->id,
            $filters
        );

        $assets = $export->query()
            ->with([
                'images' => function ($query) {
                    $query->select([
                        'id',
                        'asset_id',
                        'image_path',
                        'image_type',
                    ])
                    ->whereIn('image_type', [
                        'physical',
                        'serial_number',
                    ])
                    ->orderBy('id');
                },
            ])
            ->get();

        // Inisialisasi Image Manager
        $manager = new ImageManager(new Driver());

        foreach ($assets as $asset) {

            // Foto fisik
            $physicalImage = $asset->images
                ->firstWhere('image_type', 'physical');

            // Foto serial number
            $serialImage = $asset->images
                ->firstWhere('image_type', 'serial_number');

            // Compress foto fisik
            $asset->pdf_physical_image =
                $this->compressImageForPdf(
                    $physicalImage?->image_path,
                    $manager
                );

            // Compress foto serial number
            $asset->pdf_serial_image =
                $this->compressImageForPdf(
                    $serialImage?->image_path,
                    $manager
                );

            // Lepaskan relasi gambar yang tidak diperlukan
            $asset->unsetRelation('images');
        }

        $pdf = Pdf::loadView(
            'inventory.assets.export.outlet-pdf',
            compact('outlet', 'assets')
        )
        ->setPaper('a4', 'landscape')
        ->setOptions([
            'dpi' => 96,
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isFontSubsettingEnabled' => true,
        ]);

        $filename = 'Asset-' .
            str_replace(' ', '-', $outlet->name) .
            '-' . now()->format('Ymd-His') .
            '.pdf';

        return $pdf->download($filename);
    }

    private function compressImageForPdf(?string $imagePath, ImageManager $manager): ?string 
    {
        if (blank($imagePath)) {
            return null;
        }

        try {
            $disk = Storage::disk('public');

            if (!$disk->exists($imagePath)) {
                return null;
            }

            $originalPath = $disk->path($imagePath);

            // Folder khusus cache PDF
            $cacheDirectory = storage_path(
                'app/pdf-cache/assets'
            );

            File::ensureDirectoryExists($cacheDirectory);

            // Cache berubah jika foto original diperbarui
            $filename = md5(
                $imagePath .
                '|' . filemtime($originalPath) .
                '|400x400-q65'
            ) . '.jpg';

            $compressedPath = $cacheDirectory . '/' . $filename;

            // Gunakan hasil compress sebelumnya
            if (is_file($compressedPath)
                && filesize($compressedPath) > 0) {
                return $compressedPath;
            }

            // Resize dan compress gambar
            $image = $manager->read($originalPath);

            $image->scaleDown(
                width: 400,
                height: 400
            );

            File::replace(
                $compressedPath,
                (string) $image->toJpeg(quality: 65)
            );

            unset($image);

            return $compressedPath;

        } catch (\Throwable $e) {

            Log::warning('PDF image compression failed', [
                'image_path' => $imagePath,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function destroy(Asset $asset)
    {
        if ($asset->transfers()->exists()) {
            return back()
                ->with('error', 'This asset cannot be deleted because it has transfer history.');
        }

        $outletId = $asset->outlet_id;

        $asset->delete();

        return redirect()->route('assets.outlet', $outletId)->with('success', 'Asset deleted successfully.');
    }
}

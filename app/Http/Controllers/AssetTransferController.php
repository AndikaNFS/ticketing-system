<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Asset;
use App\Models\Outlet;
use App\Models\InventoryTransfer;
use App\Services\AssetPlacementTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetTransferController extends Controller
{
    public function index (Request $request)
    {
        $query = InventoryTransfer::with([
            'asset.inventory.category',
            'fromOutlet',
            'toOutlet',
            'creator',
        ]);

        // Filter by source outlet
        if ($request->filled('from_outlet_id')) {
            $query->where('from_outlet_id', $request->from_outlet_id);
        }

        // Filter by destination outlet
        if ($request->filled('to_outlet_id')) {
            $query->where('to_outlet_id', $request->to_outlet_id);
        }

        // Filter by start date
        if ($request->filled('start_date')) {
            $query->whereDate(
                'transfer_date',
                '>=',
                $request->start_date
            );
        }

        // Filter by end date
        if ($request->filled('end_date')) {
            $query->whereDate(
                'transfer_date',
                '<=',
                $request->end_date
            );
        }

        $transfers = $query
            ->latest('transfer_date')
            ->paginate(15)
            ->withQueryString();

        $outlets = Outlet::orderBy('name')->get();

        return view('inventory.assets.asset-transfers.index', compact('transfers', 'outlets'));

    }

    public function create(Asset $asset, Request $request)
    {
        $query = InventoryTransfer::with([
            'inventory.category',
            'toOutlet',
        ]);

        // Filter by source outlet
        if ($request->filled('to_outlet_id')) {
            $query->where('to_outlet_id', $request->to_outlet_id);
        }

        if (in_array($asset->status, ['Repair', 'Lost', 'Disposed'], true)) {
            return redirect()->route('assets.show', $asset)->with(
                'error',
                "An asset with status {$asset->status} cannot be transferred."
            );
        }

        // $asset->load(['inventory.category', 'outlet']);

        // $outlets = Outlet::where('id', '!=', $asset->outlet_id)
        //     ->orderBy('name')
        //     ->get();
        $outlets = Outlet::whereNotIn('id', [22])
            ->where('id', '!=', $asset->outlet_id)
            ->orderBy('name')
            ->get();
        // $outlets   = Outlet::whereNotIn('id', [22])->orderBy('name')->get();
        return view('inventory.assets.asset-transfers.create', compact('asset', 'outlets'));
    }

    public function store(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'to_outlet_id' => 'required|exists:outlets,id',
            'transfer_date' => 'required|date',
            'description' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($validated, $asset) {

            // Ambil ulang Asset dan kunci record selama transaksi.
            $lockedAsset = Asset::whereKey($asset->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Validate asset status.
            if (in_array($lockedAsset->status, [
                'Repair',
                'Lost',
                'Disposed',
            ], true)) {
                throw ValidationException::withMessages([
                    'to_outlet_id' => "An asset with status {$lockedAsset->status} cannot be transferred.",
                ]);
            }

            // Ensure the asset is not moved to the same outlet.
            if ((int) $validated['to_outlet_id'] === (int) $lockedAsset->outlet_id) {
                throw ValidationException::withMessages([
                    'to_outlet_id' => 'The destination outlet must be different from the source outlet.',
                ]);
            }

            $fromOutletId = $lockedAsset->outlet_id;

            // Save riawat transfer
            // InventoryTransfer::create([
            //     'inventory_id' => $lockedAsset->inventory_id,
            //     'asset_id' => $lockedAsset->id,
            //     'from_outlet_id' => $fromOutletId,
            //     'to_outlet_id' => $validated['to_outlet_id'],
            //     'quantity' => 1,
            //     'transfer_date' => $validated['transfer_date'],
            //     'status' => 'completed',
            //     'description' => $validated['description'] ?? null,
            //     'created_by' => auth()->id(),
            // ]);

            AssetPlacementTransfer::moveLocked($lockedAsset, $validated, 'completed');

            // Update the asset location.
            $lockedAsset->update([
                'outlet_id' => $validated['to_outlet_id'],
            ]);
        });

        return redirect()->route('assets.show', $asset)->with('success', 'Asset transferred successfully.');
    }

    public function show(InventoryTransfer $transfer)
    {
        $transfer->load([
            'asset.inventory.category',
            'asset.transfers' => function ($query) {
                $query->with([
                    'fromOutlet',
                    'toOutlet',
                ])
                ->orderBy('transfer_date', 'asc')
                ->orderBy('id', 'asc');
            },
            'fromOutlet',
            'toOutlet',
            'creator',
            'images',
        ]);

        return view('inventory.assets.asset-transfers.show', compact('transfer'));
    }

    public function formSelected(Request $request)
    {
        $validated = $request->validate([
            'asset_ids' => 'required|array|min:1',
            'asset_ids.*' => 'required|integer|distinct|exists:assets,id',
        ]);

        $assets = Asset::with('inventory.category')
            ->whereIn('id', $validated['asset_ids'])
            ->get();

        if ($assets->count() !== count($validated['asset_ids'])) {
            return back()->with('error', 'Some selected assets were not found.');
        }

        // Pastikan semua asset berada pada outlet yang sama
        $outletIds = $assets->pluck('outlet_id')->unique();

        if ($outletIds->count() !== 1) {
            return back()->with(
                'error',
                'Please select assets from the same outlet.'
            );
        }

        $sourceOutlet = Outlet::findOrFail($outletIds->first());

        // Outlet tujuan (exclude outlet asal)
        $outlets = Outlet::whereNotIn('id', [22])
            ->where('id', '!=', $sourceOutlet->id)
            ->orderBy('name')
            ->get();

        return view('inventory.assets.asset-transfers.transfer-selected', compact('assets', 'sourceOutlet', 'outlets'));
    }
    
    public function storeSelected(Request $request)
    {
        $validated = $request->validate([
            'asset_ids' => 'required|array|min:1',
            'asset_ids.*' => 'required|integer|distinct|exists:assets,id',
            'to_outlet_id' => 'required|integer|exists:outlets,id',
            'transfer_date' => 'required|date',
            'description' => 'nullable|string|max:1000',
        ]);

        try {
            DB::transaction(function () use ($validated) {
                // Lock selected assets to prevent concurrent transfers
                $assets = Asset::with('inventory')
                    ->whereIn('id', $validated['asset_ids'])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                // Ensure all selected assets
                if ($assets->count() !== count($validated['asset_ids'])) {
                    throw new \Exception('Some selected assets were not found.');
                }

                // Ensure assets are from the same source outlet
                $sourceOutletIds = $assets->pluck('outlet_id')->unique();

                if ($sourceOutletIds->count() !== 1) {
                    throw new \Exception(
                        'Selected assets must belong to the same source outlet.'
                    );
                }

                $fromOutletId = $sourceOutletIds->first();
                $toOutletId = $validated['to_outlet_id'];

                // Prevent transfer to the same outlet
                if ($fromOutletId == $toOutletId) {
                    throw new \Exception(
                        'Destination outlet must be different from source outlet.'
                    );
                }

                foreach ($assets as $asset) {
                    AssetPlacementTransfer::moveLocked($asset, $validated, 'Completed');
                }

                // foreach ($assets as $asset) {
                //     // Update current asset location
                //     $asset->update([
                //         'outlet_id' => $toOutletId,
                //     ]);

                //     // Create transfer history
                //     InventoryTransfer::create([
                //         'inventory_id' => $asset->inventory_id,
                //         'asset_id' => $asset->id,
                //         'from_outlet_id' => $fromOutletId,
                //         'to_outlet_id' => $toOutletId,
                //         'quantity' => 1,
                //         'transfer_date' => $validated['transfer_date'],
                //         'status' => 'Completed',
                //         'description' => $validated['description'] ?? null,
                //         'created_by' => auth()->id(),
                //     ]);
                // }
            });
            
            return redirect()->route('assets.outlet', ['outlet'=> $validated['to_outlet_id']])->with('success', 'Selected assets have been transferred successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(InventoryTransfer $transfer)
    {
        try {
            DB::transaction(function () use ($transfer) {
                // Lock transfer yang akan di hapus
                $transfer = InventoryTransfer::whereKey($transfer->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                
                // Delete hanya untuk transfer asset individual
                if (!$transfer->asset_id) {
                    throw new \RuntimeException(
                        'This transfer is not linked to an individual asset.'
                    );
                }
                // Lock asset
                $asset = Asset::whereKey($transfer->asset_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                
                // Ambil transfer terakhir dari asset ini
                $latestTransfer = InventoryTransfer::where('asset_id', $asset->id)
                    ->orderByDesc('transfer_date')
                    ->orderByDesc('id')
                    ->first();

                // Pastikan transfer yang akan dihapus adalah transfer terakhir
                if (!$latestTransfer || $latestTransfer->id !== $transfer->id) {
                    throw new \RuntimeException(
                        'Only the latest asset transfer can be deleted. Please delete the subsequent transfer first.'
                    );
                }

                // Pastikan lokasi asset saat  ini sama dengan tujuan transfer
                if ($asset->outlet_id != $transfer->to_outlet_id) {
                    throw new \RuntimeException(
                        'Asset current location does not match the transfer destination. Delete cancelled.'
                    );
                }

                // Kembalikan asset ke outlet sebelum transfer
                $asset->update([
                    'outlet_id' => $transfer->from_outlet_id,
                ]);

                // Hapus history transfer
                $transfer->delete();
            });
            
            return redirect()->back()->with('success', 'Transfer history deleted successfully. Asset location has be reverted.');
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->with('error', 'Failed to delete tranfer history. Please try again.');
        }
    }
}

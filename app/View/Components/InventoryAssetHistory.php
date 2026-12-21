<?php

namespace App\View\Components;

use App\Models\Asset;
use App\Models\InventoryRepair;
use App\Models\InventoryTransfer;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class InventoryAssetHistory extends Component
{
    public function __construct(public Asset $asset)
    {
    }

    public function render(): View
    {
        $transfers = InventoryTransfer::query()
            ->where('asset_id', $this->asset->getKey())
            ->with(['fromOutlet', 'toOutlet'])
            ->orderByRaw('CASE WHEN transfer_date IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('transfer_date')->orderByDesc('id')
            ->paginate(5, ['*'], 'transfer_page')
            ->withQueryString()->fragment('transfer-history');

        $repairs = InventoryRepair::query()
            ->where('asset_id', $this->asset->getKey())
            ->with('outlet')
            ->orderByDesc('repair_date')->orderByDesc('id')
            ->paginate(5, ['*'], 'repair_page')
            ->withQueryString()->fragment('repair-history');

        return view('components.inventory-asset-history', compact('transfers', 'repairs'));
    }
}

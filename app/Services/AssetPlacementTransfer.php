<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\InventoryTransfer;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;

final class AssetPlacementTransfer
{
    // Caller must fetch the asset using lockForUpdate() within the same transaction.
    public static function moveLocked(Asset $asset, array $validated, string $status): void
    {
        $transfer = new InventoryTransfer();
        self::checkTransaction($asset, $transfer);

        if (!$asset->exists || !$asset->outlet_id ||
            (int) $asset->outlet_id === (int) $validated['to_outlet_id'] ||
            in_array($asset->status, ['Repair', 'Lost', 'Disposed'], true)) {
            throw ValidationException::withMessages([
                'to_outlet_id' => 'Check the source, destination and status of asset #'.$asset->getKey(),
            ]);
        }

        $transfer->inventory_id = $asset->inventory_id;
        $transfer->asset_id = $asset->getKey();
        $transfer->from_outlet_id = $asset->outlet_id;
        $transfer->to_outlet_id = $validated['to_outlet_id'];
        $transfer->quantity = 1;
        $transfer->transfer_date = $validated['transfer_date'];
        $transfer->status = $status;
        $transfer->description = $validated['description'] ?? null;
        $transfer->created_by = auth()->id();
        $transfer->from_placement = $asset->placement;
        $transfer->from_user_name = $asset->assigned_user_name;
        $transfer->assignment_captured = true;
        if (!$transfer->save()) {
            throw new RuntimeException('Could not save transfer history.');
        }

        $asset->outlet_id = $transfer->to_outlet_id;
        $asset->placement = null;
        $asset->assigned_user_name = null;
        if (!$asset->save()) {
            throw new RuntimeException('Could not update asset location.');
        }
    }

    // Only call after the existing latest-transfer and destination checks in destroy().
    public static function restoreLocked(Asset $asset, InventoryTransfer $transfer): void
    {
        self::checkTransaction($asset, $transfer);
        if ((int) $transfer->asset_id !== (int) $asset->getKey() ||
            (int) $asset->outlet_id !== (int) $transfer->to_outlet_id ||
            filled($asset->placement) || filled($asset->assigned_user_name)) {
            throw ValidationException::withMessages([
                'transfer' => 'Check asset location and the current assignment before undoing this transfer.',
            ]);
        }
        $asset->outlet_id = $transfer->from_outlet_id;
        $asset->placement = $transfer->assignment_captured ? $transfer->from_placement : null;
        $asset->assigned_user_name = $transfer->assignment_captured ? $transfer->from_user_name : null;
        if (!$asset->save()) {
            throw new RuntimeException('Could not restore asset location.');
        }
    }

    private static function checkTransaction(Asset $asset, InventoryTransfer $transfer): void
    {
        if ($asset->getConnection() !== $transfer->getConnection() ||
            $asset->getConnection()->transactionLevel() < 1) {
            throw new LogicException('Use one database transaction for all selected assets.');
        }
    }
}

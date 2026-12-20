<?php

namespace App\Domains\Inventory\Actions;

use App\Domains\Shared\Support\DeleteGuard;
use App\Models\InventoryItem;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Only a piece registered by mistake can be deleted. Once it is sold, billed, has stones set in it
 * or has moved through a transfer or adjustment, deleting it would erase that history (the foreign
 * keys cascade or null out), so it is marked lost/damaged instead.
 */
class DeleteInventoryItem
{
    /**
     * @throws ValidationException when the piece has history
     */
    public function handle(InventoryItem $inventoryItem): string
    {
        return DB::transaction(function () use ($inventoryItem): string {
            $item = InventoryItem::whereKey($inventoryItem->getKey())->lockForUpdate()->firstOrFail();
            $label = "piece {$item->item_code} (".number_format((float) $item->net_weight, 3).'g)';

            if ($item->status === 'sold') {
                DeleteGuard::refuse("Can't delete {$label}: it has been sold. Its sale record must keep pointing at it.");
            }

            DeleteGuard::ensureUnused($item, $label, InventoryItem::DELETE_GUARDS);

            $item->delete();
            AuditService::log('Inventory', 'delete', "Deleted inventory {$label} (#{$item->id})");

            return $label;
        });
    }
}

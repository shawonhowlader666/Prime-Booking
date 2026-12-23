<?php

namespace App\Services;

use App\Exceptions\ActionNotAllowed;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

/** Hotel stock. Every change is a movement line, and stock can never fall below zero. */
class InventoryService
{
    public function createItem(int $hotelId, array $data, ?int $userId = null): InventoryItem
    {
        return DB::transaction(function () use ($hotelId, $data, $userId) {
            $opening = (float) ($data['current_stock'] ?? 0);
            $item = InventoryItem::create([
                ...$data,
                'hotel_id' => $hotelId,
                'unit_price' => $data['unit_price'] ?? $data['purchase_price'],
                'min_alert_stock' => $data['min_alert_stock'] ?? 0,
                'current_stock' => 0,
                'is_active' => true,
            ]);
            if (blank($item->sku)) {
                $item->update(['sku' => 'ITEM-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)]);
            }
            if ($opening > 0) {
                $this->recordPurchaseIn($hotelId, $item->id, $opening, (float) $data['purchase_price'], 'OPENING', $userId, 'Opening stock');
            }

            return $item->refresh();
        });
    }

    /** Receive stock. The item cost becomes the weighted average of old and new stock. */
    public function recordPurchaseIn(int $hotelId, int $itemId, float $quantity, float $unitCost, ?string $referenceNo = null, ?int $userId = null, ?string $notes = null): StockMovement
    {
        return DB::transaction(function () use ($hotelId, $itemId, $quantity, $unitCost, $referenceNo, $userId, $notes) {
            $item = $this->lock($hotelId, $itemId);
            $before = (float) $item->current_stock;
            $after = $before + $quantity;

            $item->update([
                'current_stock' => $after,
                'purchase_price' => round(($before * (float) $item->purchase_price + $quantity * $unitCost) / $after, 2),
            ]);

            return $this->move($item, 'PURCHASE_IN', $quantity, $unitCost, 'PO', $referenceNo, $userId, $notes);
        });
    }

    public function recordRoomIssue(int $hotelId, int $itemId, float $quantity, ?string $roomNo = null, ?int $userId = null, ?string $notes = null): StockMovement
    {
        return $this->takeOut($hotelId, $itemId, $quantity, 'ROOM_ISSUE', 'ISS', $roomNo ? "ROOM-{$roomNo}" : null, $userId, $notes);
    }

    public function recordDamageWriteOff(int $hotelId, int $itemId, float $quantity, ?int $userId = null, ?string $reason = null): StockMovement
    {
        return $this->takeOut($hotelId, $itemId, $quantity, 'DAMAGED', 'DMG', null, $userId, $reason);
    }

    /** @return array{total_items: int, total_valuation: float, low_stock_count: int, out_of_stock_count: int} */
    public function getValuationMetrics(int $hotelId): array
    {
        $row = InventoryItem::where('hotel_id', $hotelId)->where('is_active', true)->selectRaw(
            'COUNT(*) as items, COALESCE(SUM(current_stock * purchase_price), 0) as value,
             SUM(CASE WHEN current_stock > 0 AND current_stock <= min_alert_stock THEN 1 ELSE 0 END) as low,
             SUM(CASE WHEN current_stock <= 0 THEN 1 ELSE 0 END) as gone'
        )->toBase()->first();

        return [
            'total_items' => (int) $row->items,
            'total_valuation' => round((float) $row->value, 2),
            'low_stock_count' => (int) $row->low,
            'out_of_stock_count' => (int) $row->gone,
        ];
    }

    private function takeOut(int $hotelId, int $itemId, float $quantity, string $type, string $prefix, ?string $reference, ?int $userId, ?string $notes): StockMovement
    {
        return DB::transaction(function () use ($hotelId, $itemId, $quantity, $type, $prefix, $reference, $userId, $notes) {
            $item = $this->lock($hotelId, $itemId);
            if ($quantity > (float) $item->current_stock) {
                throw new ActionNotAllowed(__('Only :current_stock of :name is in stock.', ['current_stock' => $item->current_stock, 'name' => $item->name]));
            }
            $item->update(['current_stock' => (float) $item->current_stock - $quantity]);

            return $this->move($item, $type, $quantity, (float) $item->purchase_price, $prefix, $reference, $userId, $notes);
        });
    }

    private function move(InventoryItem $item, string $type, float $quantity, float $unitCost, string $prefix, ?string $reference, ?int $userId, ?string $notes): StockMovement
    {
        $movement = StockMovement::create([
            'hotel_id' => $item->hotel_id,
            'item_id' => $item->id,
            'user_id' => $userId,
            'type' => $type,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'total_cost' => round($quantity * $unitCost, 2),
            'reference_no' => $reference,
            'notes' => $notes,
        ]);
        if (blank($reference)) {
            $movement->update(['reference_no' => $prefix.'-'.now()->format('Ymd').'-'.$movement->id]);
        }

        return $movement;
    }

    private function lock(int $hotelId, int $itemId): InventoryItem
    {
        return InventoryItem::where('hotel_id', $hotelId)->lockForUpdate()->findOrFail($itemId);
    }
}

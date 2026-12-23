<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Hotel;
use App\Models\InventoryItem;
use App\Models\ItemCategory;
use App\Models\ItemSupplier;
use App\Models\ItemUnit;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    // 1. Items Directory
    public function items(Request $request): View
    {
        $hotel = $this->hotel();
        $categories = ItemCategory::where('hotel_id', $hotel->id)->where('is_active', true)->get();
        $units = ItemUnit::where('hotel_id', $hotel->id)->where('is_active', true)->get();
        $suppliers = ItemSupplier::where('hotel_id', $hotel->id)->where('is_active', true)->get();

        $metrics = $this->inventoryService->getValuationMetrics($hotel->id);

        $items = InventoryItem::with(['category', 'unit', 'supplier'])
            ->where('hotel_id', $hotel->id)
            ->when($request->filled('category_id'), fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(fn($sub) => $sub->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%"));
            })
            ->latest()
            ->paginate(15);

        return view('pages.items-list', compact('hotel', 'items', 'categories', 'units', 'suppliers', 'metrics'));
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'sku' => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('inventory_items')->where('hotel_id', $hotel->id)],
            'category_id' => 'nullable|tenant_exists:item_categories',
            'unit_id' => 'nullable|tenant_exists:item_units',
            'supplier_id' => 'nullable|tenant_exists:item_suppliers',
            'purchase_price' => 'required|numeric|min:0',
            'unit_price' => 'nullable|numeric|min:0',
            'current_stock' => 'nullable|numeric|min:0',
            'min_alert_stock' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $item = $this->inventoryService->createItem($hotel->id, $validated, $request->user()->id);

        return redirect()->back()->with('success', __(':name added.', ['name' => $item->name]));
    }

    public function purchaseStock(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'item_id' => 'required|tenant_exists:inventory_items',
            'quantity' => 'required|numeric|min:0.01',
            'unit_cost' => 'required|numeric|min:0',
            'reference_no' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
        ]);

        $movement = $this->inventoryService->recordPurchaseIn(
            $hotel->id,
            $validated['item_id'],
            (float) $validated['quantity'],
            (float) $validated['unit_cost'],
            $validated['reference_no'] ?? null,
            $request->user()?->id,
            $validated['notes'] ?? null
        );

        return redirect()->back()->with('success', 'Purchase saved.');
    }

    public function recordDamage(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'item_id' => 'required|tenant_exists:inventory_items',
            'quantity' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:255',
        ]);

        $this->inventoryService->recordDamageWriteOff(
            $hotel->id,
            $validated['item_id'],
            (float) $validated['quantity'],
            $request->user()?->id,
            $validated['reason']
        );

        return redirect()->back()->with('success', 'Saved.');
    }

    public function issue(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => 'required|tenant_exists:inventory_items',
            'quantity' => 'required|numeric|min:0.01',
            'room_number' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:255',
        ]);
        $this->inventoryService->recordRoomIssue($this->hotelId(), (int) $data['item_id'], (float) $data['quantity'],
            $data['room_number'] ?? null, $request->user()->id, $data['notes'] ?? null);

        return back()->with('success', 'Stock issued.');
    }

    // 4. Suppliers
    public function suppliers(Request $request): View
    {
        $hotel = $this->hotel();
        $suppliers = ItemSupplier::withCount('items')
            ->where('hotel_id', $hotel->id)
            ->latest()
            ->paginate(15);

        return view('pages.items-suppliers-list', compact('hotel', 'suppliers'));
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $hotel = $this->hotel();

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'company_name' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:100',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'tax_number' => 'nullable|string|max:50',
        ]);

        ItemSupplier::create([
            'hotel_id' => $hotel->id,
            'name' => $validated['name'],
            'company_name' => $validated['company_name'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'tax_number' => $validated['tax_number'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', __(':name added.', ['name' => $validated['name']]));
    }

    // 5. Damaged & Destroyed Goods
    public function destroyedList(Request $request): View
    {
        $hotel = $this->hotel();
        $items = InventoryItem::where('hotel_id', $hotel->id)->where('is_active', true)->get();

        $damages = StockMovement::with(['item.category', 'user'])
            ->where('hotel_id', $hotel->id)
            ->where('type', 'DAMAGED')
            ->latest()
            ->paginate(15);

        return view('pages.items-destroyed-list', compact('hotel', 'damages', 'items'));
    }

    // 6. Reports
    public function stockReport(Request $request)
    {
        $hotel = $this->hotel();

        if ($request->get('export') === 'csv') {
            $items = InventoryItem::with(['category', 'unit', 'supplier'])
                ->where('hotel_id', $hotel->id)
                ->get();
            $filename = 'stock-inventory-report-' . date('Y-m-d') . '.csv';
            return response()->streamDownload(function () use ($items) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['SKU', 'Item Name', 'Category', 'Current Stock', 'Unit', 'Unit Cost', 'Total Valuation', 'Status']);
                foreach ($items as $item) {
                    $status = (float) $item->current_stock <= 0 ? 'OUT_OF_STOCK' : ((float) $item->current_stock <= (float) $item->min_alert_stock ? 'LOW_STOCK' : 'OK');
                    fputcsv($handle, [
                        $item->sku ?? '',
                        $item->name,
                        $item->category?->name ?? '',
                        $item->current_stock,
                        $item->unit?->name ?? '',
                        $item->purchase_price,
                        round($item->current_stock * $item->purchase_price, 2),
                        $status,
                    ]);
                }
                fclose($handle);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $metrics = $this->inventoryService->getValuationMetrics($hotel->id);

        $items = InventoryItem::with(['category', 'unit', 'supplier'])
            ->where('hotel_id', $hotel->id)
            ->latest()
            ->paginate(20);

        return view('pages.stock-report', compact('hotel', 'items', 'metrics'));
    }

    public function purchaseReport(Request $request)
    {
        $hotel = $this->hotel();

        if ($request->get('export') === 'csv') {
            $purchases = StockMovement::with(['item.supplier', 'user'])
                ->where('hotel_id', $hotel->id)
                ->where('type', 'PURCHASE_IN')
                ->get();
            $filename = 'purchase-report-' . date('Y-m-d') . '.csv';
            return response()->streamDownload(function () use ($purchases) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Date', 'Reference No', 'Item Name', 'Supplier', 'Quantity', 'Unit Cost', 'Total Cost', 'Received By']);
                foreach ($purchases as $p) {
                    fputcsv($handle, [
                        $p->created_at?->format('Y-m-d H:i'),
                        $p->reference_no ?? '',
                        $p->item?->name ?? '',
                        $p->item?->supplier?->name ?? '',
                        $p->quantity,
                        $p->unit_cost,
                        $p->total_cost,
                        $p->user?->name ?? '',
                    ]);
                }
                fclose($handle);
            }, $filename, ['Content-Type' => 'text/csv']);
        }

        $purchases = StockMovement::with(['item.supplier', 'user'])
            ->where('hotel_id', $hotel->id)
            ->where('type', 'PURCHASE_IN')
            ->latest()
            ->paginate(20);

        $totalPurchasesValuation = StockMovement::where('hotel_id', $hotel->id)
            ->where('type', 'PURCHASE_IN')
            ->sum('total_cost');

        return view('pages.purchase-report', compact('hotel', 'purchases', 'totalPurchasesValuation'));
    }
}

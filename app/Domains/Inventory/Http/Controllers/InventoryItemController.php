<?php

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Inventory\Actions\DeleteInventoryItem;
use App\Domains\Inventory\Actions\RegisterInventoryItem;
use App\Domains\Inventory\Http\Requests\StoreInventoryItemRequest;
use App\Domains\Inventory\Support\MetalPurities;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Consumable;
use App\Models\Counter;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InventoryItemController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->value();

        $items = InventoryItem::with(['product', 'branch', 'counter', 'supplier'])
            ->withCount(array_keys(InventoryItem::DELETE_GUARDS))
            ->when($request->integer('branch_id'), fn ($query, int $branchId) => $query->where('branch_id', $branchId))
            ->when($request->string('status')->value(), fn ($query, string $status) => $query->where('status', $status))
            ->when($request->string('metal_type')->value(), fn ($query, string $metal) => $query->whereHas('product', fn ($product) => $product->where('metal_type', $metal)))
            ->when($search !== '', fn ($query) => $query->where(fn ($where) => $where->where('item_code', 'like', "%{$search}%")->orWhere('barcode', 'like', "%{$search}%")->orWhere('huid', 'like', "%{$search}%")))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('inventory.items', [
            'items' => $items,
            'products' => Product::where('status', 'active')->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)->get(),
            'counters' => Counter::with('branch')->where('is_active', true)->get(),
            'suppliers' => Supplier::where('is_active', true)->get(),
            'consumables' => Consumable::with('branch')->get(),
            'purities' => MetalPurities::purities(),
        ]);
    }

    public function store(StoreInventoryItemRequest $request, RegisterInventoryItem $registerItem): RedirectResponse
    {
        $item = $registerItem->handle($request->validated(), $request->user());

        return back()->with('success', "Piece {$item->item_code} registered with barcode {$item->barcode}.");
    }

    public function destroy(InventoryItem $inventoryItem, DeleteInventoryItem $deleteItem): RedirectResponse
    {
        $label = $deleteItem->handle($inventoryItem);

        return back()->with('success', ucfirst($label).' deleted.');
    }
}

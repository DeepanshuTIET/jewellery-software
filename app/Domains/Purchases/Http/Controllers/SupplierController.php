<?php

namespace App\Domains\Purchases\Http\Controllers;

use App\Domains\Purchases\Actions\CreateSupplier;
use App\Domains\Purchases\Actions\DeleteSupplier;
use App\Domains\Purchases\Http\Requests\StoreSupplierRequest;
use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;

class SupplierController extends Controller
{
    public function store(StoreSupplierRequest $request, CreateSupplier $createSupplier): RedirectResponse
    {
        $supplier = $createSupplier->handle($request->validated());

        return back()->with('success', "Supplier {$supplier->name} registered as {$supplier->code}.");
    }

    public function destroy(Supplier $supplier, DeleteSupplier $deleteSupplier): RedirectResponse
    {
        $deleteSupplier->handle($supplier);

        return back()->with('success', "Supplier {$supplier->name} deleted successfully.");
    }
}

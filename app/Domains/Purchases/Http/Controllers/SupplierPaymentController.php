<?php

namespace App\Domains\Purchases\Http\Controllers;

use App\Domains\Purchases\Actions\RecordSupplierPayment;
use App\Domains\Purchases\Http\Requests\StoreSupplierPaymentRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class SupplierPaymentController extends Controller
{
    public function store(StoreSupplierPaymentRequest $request, RecordSupplierPayment $recordSupplierPayment): RedirectResponse
    {
        $recordSupplierPayment->handle($request->validated());

        return back()->with('success', 'Supplier payment recorded.');
    }
}

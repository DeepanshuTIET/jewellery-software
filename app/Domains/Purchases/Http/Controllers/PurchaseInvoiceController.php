<?php

namespace App\Domains\Purchases\Http\Controllers;

use App\Domains\Purchases\Actions\DeletePurchaseInvoice;
use App\Domains\Purchases\Actions\RecordPurchaseInvoice;
use App\Domains\Purchases\Http\Requests\StorePurchaseInvoiceRequest;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PurchaseInvoiceController extends Controller
{
    public function index(): View
    {
        return view('purchases.index', [
            'suppliers' => Supplier::withSum('purchaseInvoices', 'total_amount')
                ->withSum('purchaseInvoices', 'paid_amount')
                ->latest()
                ->get(),
            'purchaseOrders' => PurchaseOrder::with(['supplier', 'branch'])->latest()->take(15)->get(),
            'purchaseInvoices' => PurchaseInvoice::with(['supplier', 'branch'])->latest()->take(20)->get(),
            'branches' => Branch::where('is_active', true)->get(),
            'paymentMethods' => SupplierPayment::METHODS,
            'metals' => PurchaseInvoice::METALS,
            'supplierCategories' => Supplier::CATEGORIES,
        ]);
    }

    public function store(StorePurchaseInvoiceRequest $request, RecordPurchaseInvoice $recordPurchaseInvoice): RedirectResponse
    {
        $invoice = $recordPurchaseInvoice->handle($request->validated());

        return back()->with('success', "Purchase bill {$invoice->bill_no} recorded.");
    }

    public function destroy(PurchaseInvoice $purchaseInvoice, DeletePurchaseInvoice $deletePurchaseInvoice): RedirectResponse
    {
        $deletePurchaseInvoice->handle($purchaseInvoice);

        return back()->with('success', "Purchase invoice {$purchaseInvoice->bill_no} deleted successfully.");
    }
}

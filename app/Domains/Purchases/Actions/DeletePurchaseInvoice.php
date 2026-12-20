<?php

namespace App\Domains\Purchases\Actions;

use App\Domains\Shared\Support\DeleteGuard;
use App\Models\PurchaseInvoice;
use App\Services\AuditService;
use App\Services\CurrencyFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeletePurchaseInvoice
{
    /**
     * Deletes a purchase bill nothing has been paid against. Once money has gone to the supplier the
     * bill is part of the payables history and stays.
     *
     * @throws ValidationException when the bill has payments
     */
    public function handle(PurchaseInvoice $purchaseInvoice): void
    {
        DB::transaction(function () use ($purchaseInvoice): void {
            $locked = PurchaseInvoice::whereKey($purchaseInvoice->getKey())->lockForUpdate()->first()
                ?? DeleteGuard::refuse("Purchase bill {$purchaseInvoice->bill_no} was already deleted.");

            $label = "purchase bill {$locked->bill_no}";

            DeleteGuard::ensureUnused($locked, $label, ['payments' => 'supplier payment(s)']);

            if ((float) $locked->paid_amount > 0) {
                DeleteGuard::refuse("Can't delete {$label}: ".CurrencyFormatter::inr($locked->paid_amount, 2).' has already been paid against it.');
            }

            $locked->delete();

            AuditService::log('Purchases', 'delete', "Deleted {$label}");
        });
    }
}

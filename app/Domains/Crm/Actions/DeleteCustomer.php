<?php

namespace App\Domains\Crm\Actions;

use App\Domains\Shared\Support\DeleteGuard;
use App\Models\Customer;
use App\Services\AuditService;
use App\Services\CurrencyFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a customer only when nothing with history points at them. Foreign keys would otherwise
 * erase gold-scheme savings, custom orders and repair jobs, and turn invoices into walk-in sales.
 */
class DeleteCustomer
{
    /**
     * @throws ValidationException
     */
    public function handle(Customer $customer): void
    {
        DB::transaction(function () use ($customer): void {
            $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);

            DeleteGuard::ensureUnused($locked, $locked->name, [
                'invoices' => 'invoice(s)',
                'goldSchemes' => 'gold scheme(s)',
                'customOrders' => 'custom order(s)',
                'repairJobs' => 'repair job(s)',
                'oldGoldPurchases' => 'old-gold receipt(s)',
            ]);

            if ((float) $locked->outstanding_balance != 0.0) {
                DeleteGuard::refuse("Can't delete {$locked->name}: they have an outstanding balance of ".CurrencyFormatter::inr((float) $locked->outstanding_balance, 2).'.');
            }

            $locked->delete();

            AuditService::log('CRM', 'delete_customer', "Deleted customer {$locked->name} ({$locked->customer_code})");
        });
    }
}

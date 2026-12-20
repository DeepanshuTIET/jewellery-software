<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Shared\Support\DeleteGuard;
use App\Models\Branch;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a showroom branch that has no business history. Every table below cascades from branches, so a
 * delete would otherwise erase invoices, stock, bills, savings schemes and payroll for that branch.
 */
class DeleteBranch
{
    /** @var array<string, string> relation on Branch => label used in the refusal */
    public const DEPENDENTS = [
        'users' => 'staff member(s)',
        'invoices' => 'invoice(s)',
        'salesReturns' => 'sales return(s)',
        'inventoryItems' => 'inventory piece(s)',
        'stockMovements' => 'stock movement(s)',
        'stockAdjustments' => 'stock adjustment(s)',
        'outgoingTransfers' => 'outgoing stock transfer(s)',
        'incomingTransfers' => 'incoming stock transfer(s)',
        'consumables' => 'consumable stock item(s)',
        'oldGoldPurchases' => 'old gold receipt(s)',
        'purchaseOrders' => 'purchase order(s)',
        'purchaseInvoices' => 'purchase bill(s)',
        'goldSchemes' => 'gold scheme(s)',
        'repairJobs' => 'repair job(s)',
        'customOrders' => 'custom order(s)',
        'manufacturingOrders' => 'manufacturing order(s)',
        'vouchers' => 'voucher(s)',
        'expenses' => 'expense(s)',
        'attendances' => 'attendance record(s)',
        'salaryPayments' => 'salary payment(s)',
    ];

    /**
     * @throws ValidationException
     */
    public function handle(Branch $branch): string
    {
        return DB::transaction(function () use ($branch): string {
            $branch = Branch::query()->lockForUpdate()->findOrFail($branch->id);

            if ($branch->is_head_office) {
                DeleteGuard::refuse("{$branch->name} is the head office and can't be deleted.");
            }

            DeleteGuard::ensureUnused($branch, "branch {$branch->name}", self::DEPENDENTS);

            $name = $branch->name;
            $branch->delete();

            AuditService::log('Branch', 'delete', "Deleted branch {$name}");

            return $name;
        });
    }
}

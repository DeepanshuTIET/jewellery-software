<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Support\VoucherLedger;
use App\Domains\Shared\Support\DeleteGuard;
use App\Models\FinancialAccount;
use App\Models\Voucher;
use App\Services\AuditService;
use App\Services\CurrencyFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteVoucher
{
    /**
     * Deletes a voucher and reverses exactly the balance change it applied, in one transaction.
     * A voucher that applied nothing (journals, and contras posted before contras moved money) is
     * deleted without touching balances. The voucher row is locked first, so a double-submitted
     * delete reverses only once.
     *
     * @throws ValidationException when the reversal can't be applied
     */
    public function handle(Voucher $voucher): void
    {
        DB::transaction(function () use ($voucher): void {
            $locked = Voucher::whereKey($voucher->getKey())->lockForUpdate()->first()
                ?? DeleteGuard::refuse("Voucher {$voucher->voucher_no} was already deleted.");

            if ($locked->balance_applied) {
                if ($locked->type === 'contra' && $locked->contra_account_id === null) {
                    DeleteGuard::refuse("Can't delete voucher {$locked->voucher_no}: the account it moved money to no longer exists, so it can't be reversed.");
                }

                VoucherLedger::apply(
                    VoucherLedger::reversalOf($locked),
                    'delete',
                    fn (FinancialAccount $account): string => "Can't delete voucher {$locked->voucher_no}: reversing it would take {$account->name} (".VoucherLedger::formatBalance($account).') below zero.',
                );
            }

            $locked->delete();

            AuditService::log('Finance', 'delete_voucher', "Deleted {$locked->type} voucher {$locked->voucher_no} for ".CurrencyFormatter::inr($locked->amount, 2).($locked->balance_applied ? ' and reversed its balance change' : '; it had changed no balances'));
        });
    }
}

<?php

namespace App\Domains\Finance\Actions;

use App\Domains\Finance\Support\VoucherLedger;
use App\Domains\Shared\Support\UniqueCode;
use App\Models\FinancialAccount;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AuditService;
use App\Services\CurrencyFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PostVoucher
{
    /**
     * Posts a voucher and applies it to the account balances in one transaction.
     *
     * @param  array{branch_id: int|string, type: string, account_id: int|string, contra_account_id?: int|string|null, amount: float|string, voucher_date: string, narration: string}  $data
     *
     * @throws ValidationException when an account would go below zero
     */
    public function handle(array $data, User $postedBy): Voucher
    {
        $amount = round((float) $data['amount'], 2);
        $contraAccountId = $data['type'] === 'contra' ? (int) $data['contra_account_id'] : null;

        return DB::transaction(function () use ($data, $amount, $contraAccountId, $postedBy): Voucher {
            VoucherLedger::apply(
                VoucherLedger::movements($data['type'], (int) $data['account_id'], $contraAccountId, $amount),
                'amount',
                fn (FinancialAccount $account): string => "{$account->name} has ".VoucherLedger::formatBalance($account).'; this voucher would take it below zero.',
            );

            $voucher = UniqueCode::create(fn (): Voucher => Voucher::create([
                'voucher_no' => 'VCH-'.strtoupper(Str::random(6)),
                'branch_id' => $data['branch_id'],
                'type' => $data['type'],
                'account_id' => $data['account_id'],
                'contra_account_id' => $contraAccountId,
                'amount' => $amount,
                'balance_applied' => $data['type'] !== 'journal',
                'voucher_date' => $data['voucher_date'],
                'narration' => $data['narration'],
                'created_by' => $postedBy->id,
            ]));

            AuditService::log('Finance', 'create_voucher', "Posted {$voucher->type} voucher {$voucher->voucher_no} for ".CurrencyFormatter::inr($amount, 2), $voucher);

            return $voucher;
        });
    }
}

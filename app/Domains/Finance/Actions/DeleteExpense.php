<?php

namespace App\Domains\Finance\Actions;

use App\Models\Expense;
use App\Services\AuditService;
use App\Services\CurrencyFormatter;

class DeleteExpense
{
    /**
     * Expenses change no account balance, so deleting one needs no reversal.
     */
    public function handle(Expense $expense): void
    {
        $expense->delete();

        AuditService::log('Finance', 'delete_expense', "Deleted expense {$expense->category} (".CurrencyFormatter::inr($expense->amount, 2).')');
    }
}

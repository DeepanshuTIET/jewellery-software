<?php

namespace App\Domains\Finance\Actions;

use App\Models\Expense;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CurrencyFormatter;

class RecordExpense
{
    /**
     * @param  array{branch_id: int|string, category: string, amount: float|string, expense_date: string, paid_via: string, description: string}  $data
     */
    public function handle(array $data, User $recordedBy): Expense
    {
        $expense = Expense::create([
            'branch_id' => $data['branch_id'],
            'category' => $data['category'],
            'amount' => round((float) $data['amount'], 2),
            'expense_date' => $data['expense_date'],
            'paid_via' => $data['paid_via'],
            'description' => $data['description'],
            'created_by' => $recordedBy->id,
        ]);

        AuditService::log('Finance', 'create_expense', "Recorded expense {$expense->category} (".CurrencyFormatter::inr($expense->amount, 2).") via {$expense->paid_via}", $expense);

        return $expense;
    }
}

<?php

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Finance\Actions\DeleteExpense;
use App\Domains\Finance\Actions\RecordExpense;
use App\Domains\Finance\Http\Requests\StoreExpenseRequest;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\CurrencyFormatter;
use Illuminate\Http\RedirectResponse;

class ExpenseController extends Controller
{
    public function store(StoreExpenseRequest $request, RecordExpense $recordExpense): RedirectResponse
    {
        $recordExpense->handle($request->validated(), $request->user());

        return back()->with('success', 'Expense recorded.');
    }

    public function destroy(Expense $expense, DeleteExpense $deleteExpense): RedirectResponse
    {
        $deleteExpense->handle($expense);

        return back()->with('success', "Expense {$expense->category} (".CurrencyFormatter::inr($expense->amount, 2).') deleted.');
    }
}

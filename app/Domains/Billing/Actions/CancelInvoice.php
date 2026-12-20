<?php

namespace App\Domains\Billing\Actions;

use App\Domains\Billing\Support\SoldPieces;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceModification;
use App\Models\LoyaltyTransaction;
use App\Models\SalesReturn;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancels a sale once: puts its pieces back in stock, takes its unpaid balance off the customer's
 * outstanding, takes back the loyalty points it earned and frees its old-gold receipt.
 *
 * Money already received is not refunded here; the cancellation note records the amount to settle.
 */
class CancelInvoice
{
    /**
     * @return list<string> item codes restored to stock
     *
     * @throws ValidationException when the invoice can't be cancelled (key "cancel")
     */
    public function handle(Invoice $invoice, ?string $reason, User $user): array
    {
        return DB::transaction(function () use ($invoice, $reason, $user): array {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $this->ensureCancellable($invoice);

            $restored = SoldPieces::restore($invoice, 'sale_cancelled', "Invoice {$invoice->invoice_no} cancelled", $user);
            $pointsReversed = $this->reverseCustomer($invoice);
            $receipts = $invoice->oldGoldPurchases()->lockForUpdate()->get();
            $invoice->oldGoldPurchases()->update(['invoice_id' => null]);

            $balanceDue = (float) $invoice->balance_due;
            $invoice->update(['status' => 'cancelled', 'balance_due' => 0]);

            InvoiceModification::create([
                'invoice_id' => $invoice->id,
                'user_id' => $user->id,
                'action' => 'cancelled',
                'details' => trim(($reason ?: 'Cancelled by user').' | Paid '.number_format((float) $invoice->paid_amount, 2, '.', '')
                    .', balance written off '.number_format($balanceDue, 2, '.', '')
                    .', loyalty reversed '.$pointsReversed
                    .', pieces restored: '.($restored === [] ? 'none' : implode(', ', $restored))),
            ]);

            AuditService::log('POS', 'cancel', "Cancelled invoice {$invoice->invoice_no}", $invoice, array_filter([
                'restored_pieces' => $restored,
                'loyalty_reversed' => $pointsReversed,
                'balance_written_off' => $balanceDue,
                'old_gold_released' => $receipts->pluck('receipt_no')->all(),
            ]));

            return $restored;
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureCancellable(Invoice $invoice): void
    {
        $refusal = match (true) {
            $invoice->invoice_type === 'estimate' => "{$invoice->invoice_no} is an estimate. Estimates aren't cancelled; delete it instead.",
            $invoice->status === 'cancelled' => "{$invoice->invoice_no} is already cancelled.",
            $invoice->status === 'returned' => "{$invoice->invoice_no} has been returned, so it can't be cancelled.",
            SalesReturn::where('invoice_id', $invoice->id)->where('status', 'pending_approval')->exists() => "{$invoice->invoice_no} has a sales return waiting for approval. Decide or delete the return first.",
            default => null,
        };

        if ($refusal !== null) {
            throw ValidationException::withMessages(['cancel' => $refusal]);
        }
    }

    /**
     * Takes back what checkout added to the customer: the unpaid balance and the points earned. Neither
     * goes below zero (points may have been redeemed since); the points actually taken back are recorded.
     */
    private function reverseCustomer(Invoice $invoice): int
    {
        if ($invoice->customer_id === null) {
            return 0;
        }

        $customer = Customer::lockForUpdate()->find($invoice->customer_id);

        if ($customer === null) {
            return 0;
        }

        $outstanding = (float) $customer->outstanding_balance;
        $customer->outstanding_balance = max(0, round($outstanding - (float) $invoice->balance_due, 2));

        $earned = (int) LoyaltyTransaction::where('customer_id', $customer->id)
            ->where('reference', $invoice->invoice_no)
            ->sum('points');
        $reversed = max(0, min($earned, (int) $customer->loyalty_points));
        $customer->loyalty_points = (int) $customer->loyalty_points - $reversed;
        $customer->save();

        if ($reversed > 0) {
            LoyaltyTransaction::create([
                'customer_id' => $customer->id,
                'points' => -$reversed,
                'type' => 'adjust',
                'reference' => $invoice->invoice_no,
                'description' => "Reversed: invoice {$invoice->invoice_no} cancelled",
            ]);
        }

        return $reversed;
    }
}

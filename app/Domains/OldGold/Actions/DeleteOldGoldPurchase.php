<?php

namespace App\Domains\OldGold\Actions;

use App\Domains\Shared\Support\DeleteGuard;
use App\Models\ApprovalRequest;
use App\Models\OldGoldPurchase;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an old-gold receipt that is still only a record: not adjusted on a bill and not sent to the
 * refinery. Deleting a pending receipt withdraws its approval request.
 */
class DeleteOldGoldPurchase
{
    /**
     * @throws ValidationException (key "delete")
     */
    public function handle(OldGoldPurchase $record): void
    {
        DB::transaction(function () use ($record): void {
            $record = OldGoldPurchase::lockForUpdate()->findOrFail($record->id);

            if (! $record->isDeletable()) {
                DeleteGuard::refuse($record->invoice_id !== null
                    ? "Can't delete {$record->receipt_no}: it is adjusted on an invoice. Cancel that invoice first."
                    : "Can't delete {$record->receipt_no}: the gold has gone to ".($record->refinery_name ?: 'the refinery').' and the receipt is its custody record.');
            }

            ApprovalRequest::where('subject_type', OldGoldPurchase::class)
                ->where('subject_id', $record->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'decision_notes' => 'Withdrawn: the old gold receipt was deleted.',
                    'decided_at' => now(),
                ]);

            $record->delete();

            AuditService::log('OldGold', 'delete', "Deleted old gold purchase {$record->receipt_no}");
        });
    }
}

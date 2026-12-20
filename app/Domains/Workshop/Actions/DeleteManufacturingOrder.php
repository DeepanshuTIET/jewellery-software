<?php

namespace App\Domains\Workshop\Actions;

use App\Domains\Shared\Support\DeleteGuard;
use App\Models\ManufacturingOrder;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes a job that is still at metal issue (e.g. entered by mistake). Later jobs keep the issued-metal record.
 */
class DeleteManufacturingOrder
{
    /**
     * @throws ValidationException when the job has moved past metal issue
     */
    public function handle(ManufacturingOrder $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = ManufacturingOrder::query()->lockForUpdate()->findOrFail($order->getKey());

            if (($reason = $order->deletionBlocker()) !== null) {
                DeleteGuard::refuse($reason);
            }

            $order->delete();

            AuditService::log('Manufacturing', 'delete', "Deleted manufacturing order {$order->job_no}");
        });
    }
}

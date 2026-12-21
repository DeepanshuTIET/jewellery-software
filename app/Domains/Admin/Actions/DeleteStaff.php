<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Support\StaffRoles;
use App\Domains\Shared\Support\DeleteGuard;
use App\Models\ApprovalRequest;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\SalaryPayment;
use App\Models\StockAdjustment;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an employee account. Refuses to delete yourself, the last active admin, or an employee whose
 * salary, attendance, leave, approval or stock records would be erased with them (those foreign keys cascade).
 * Such an employee is deactivated instead (SetStaffActive).
 */
class DeleteStaff
{
    /**
     * @throws ValidationException
     */
    public function handle(User $employee, User $deletedBy): string
    {
        return DB::transaction(function () use ($employee, $deletedBy): string {
            $employee = User::query()->lockForUpdate()->findOrFail($employee->id);

            StaffRoles::ensureMayRemoveAccess($employee, $deletedBy, 'delete');

            $this->ensureNoHistory($employee);

            $name = $employee->name;
            $employee->delete();

            AuditService::log('Staff', 'delete', "Deleted employee {$name}");

            return $name;
        });
    }

    /**
     * @throws ValidationException
     */
    private function ensureNoHistory(User $employee): void
    {
        $dependents = [
            'salary payment(s)' => SalaryPayment::where('user_id', $employee->id)->count(),
            'attendance record(s)' => Attendance::where('user_id', $employee->id)->count(),
            'leave request(s)' => LeaveRequest::where('user_id', $employee->id)->count(),
            'approval request(s) they raised' => ApprovalRequest::where('requested_by', $employee->id)->count(),
            'stock transfer(s) they started' => StockTransfer::where('initiated_by', $employee->id)->count(),
            'stock adjustment(s) they requested' => StockAdjustment::where('requested_by', $employee->id)->count(),
        ];

        $inUse = [];

        foreach ($dependents as $noun => $count) {
            if ($count > 0) {
                $inUse[] = "{$count} {$noun}";
            }
        }

        if ($inUse !== []) {
            $listing = count($inUse) === 1
                ? $inUse[0]
                : implode(', ', array_slice($inUse, 0, -1)).' and '.end($inUse);

            DeleteGuard::refuse("Can't delete {$employee->name}: they still have {$listing}. Deactivate the account instead.");
        }
    }
}

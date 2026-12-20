<?php

namespace App\Domains\Admin\Actions;

use App\Domains\Admin\Support\StaffRoles;
use App\Domains\Shared\Authorization\Permissions;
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
 */
class DeleteStaff
{
    /**
     * @throws ValidationException
     */
    public function handle(User $employee, User $deletedBy): string
    {
        if ($employee->is($deletedBy)) {
            DeleteGuard::refuse("You can't delete your own account while you are signed in with it.");
        }

        return DB::transaction(function () use ($employee, $deletedBy): string {
            $employee = User::query()->lockForUpdate()->findOrFail($employee->id);
            $fullAccessRoles = StaffRoles::fullAccess();

            if (in_array($employee->role, $fullAccessRoles, true)) {
                if (! $deletedBy->canUseModule(Permissions::ADMIN_ONLY)) {
                    DeleteGuard::refuse("Only an admin can delete {$employee->name}, because the account has full access.");
                }

                $otherActiveAdmins = User::query()
                    ->whereIn('role', $fullAccessRoles)
                    ->where('is_active', true)
                    ->whereKeyNot($employee->id)
                    ->lockForUpdate()
                    ->count();

                if ($employee->is_active && $otherActiveAdmins === 0) {
                    DeleteGuard::refuse("Can't delete {$employee->name}: they are the last active admin. Register another admin first.");
                }
            }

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

            DeleteGuard::refuse("Can't delete {$employee->name}: they still have {$listing}.");
        }
    }
}

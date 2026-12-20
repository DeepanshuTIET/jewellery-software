<?php

namespace App\Domains\Admin\Support;

use App\Models\RolePermission;

/**
 * Which roles count as admins for the staff guards: "admin" itself plus any role granted the "*" wildcard.
 */
class StaffRoles
{
    /**
     * @return list<string>
     */
    public static function fullAccess(): array
    {
        $wildcardRoles = RolePermission::all()
            ->filter(fn (RolePermission $row): bool => in_array('*', $row->permissions ?? [], true))
            ->pluck('role')
            ->all();

        return array_values(array_unique(['admin', ...$wildcardRoles]));
    }

    public static function isFullAccess(string $role): bool
    {
        return in_array($role, self::fullAccess(), true);
    }
}

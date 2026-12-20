<?php

namespace App\Domains\Admin\Actions;

use App\Models\Branch;
use App\Services\AuditService;

class CreateBranch
{
    /**
     * @param  array{name: string, code: string, phone?: string|null, city?: string|null, state?: string|null, gstin?: string|null, address?: string|null}  $data
     */
    public function handle(array $data): Branch
    {
        // Blank fields are left out so a cleared state falls back to the column default instead of failing NOT NULL.
        $branch = Branch::create(array_filter($data, fn (mixed $value): bool => $value !== null));

        AuditService::log('Branch', 'create', "Created branch {$branch->name} ({$branch->code})", $branch);

        return $branch;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Role;

use App\Models\Role;
use Illuminate\Http\Request;

interface RoleServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Role;

    public function findForShow(int|string $id): ?Role;

    public function create(Request $request): Role;

    public function update(int|string $id, Request $request): Role;

    public function delete(int|string $id, Request $request): bool;

    /**
     * @param  iterable<int, \App\Models\Permission>  $permissions
     * @param  list<string>  $selectedNames
     * @return array<string, array<string, mixed>>
     */
    public function groupPermissions(iterable $permissions, array $selectedNames = []): array;
}

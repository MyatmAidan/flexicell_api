<?php

declare(strict_types=1);

namespace App\Services\User;

use App\Models\User;
use Illuminate\Http\Request;

interface UserServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?User;

    public function create(Request $request): User;

    public function update(int|string $id, Request $request): User;

    public function delete(int|string $id, Request $request): bool;
}

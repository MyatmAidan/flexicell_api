<?php

declare(strict_types=1);

namespace App\Repositories\Device;

use App\Models\Device;
use Illuminate\Http\Request;

interface DeviceRepositoryInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Device;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Device;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Device $device, array $data): Device;

    public function delete(int|string $id): bool;
}

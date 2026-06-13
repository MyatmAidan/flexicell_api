<?php

declare(strict_types=1);

namespace App\Repositories\PhoneModel;

use App\Models\Phone_model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

interface PhoneModelRepositoryInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Phone_model;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Phone_model;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Phone_model $phoneModel, array $data): Phone_model;

    public function delete(int|string $id): bool;
}

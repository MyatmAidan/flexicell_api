<?php

declare(strict_types=1);

namespace App\Repositories\PhoneModel;

use App\Models\Phone_model;
use App\Utility;
use Illuminate\Http\Request;

class PhoneModelRepository implements PhoneModelRepositoryInterface
{
    public function getAll(Request $request)
    {
        $query = Phone_model::query()->with(['brand', 'category']);
        $query = Utility::applySearch($request, $query, [
            'model_name',
            'brand.brand_name',
            'category.category_name',
        ]);
        $query = Utility::applySort($request, $query, ['model_name', 'created_at'], 'created_at');
        $query = Utility::applyFilter($request, $query, ['brand_id', 'category_id']);
        $query = Utility::applyLatestTimestamp($request, $query);

        return Utility::applyPagination($request, $query, 15);
    }

    public function findById(int|string $id): ?Phone_model
    {
        return Phone_model::with(['brand', 'category'])->find($id);
    }

    public function create(array $data): Phone_model
    {
        return Phone_model::create($data);
    }

    public function update(Phone_model $phoneModel, array $data): Phone_model
    {
        $phoneModel->update($data);

        return $phoneModel->fresh(['brand', 'category']);
    }

    public function delete(int|string $id): bool
    {
        $phoneModel = Phone_model::find($id);
        if (! $phoneModel) {
            return false;
        }

        return (bool) $phoneModel->delete();
    }
}

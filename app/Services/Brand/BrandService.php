<?php

declare(strict_types=1);

namespace App\Services\Brand;

use App\Exceptions\CannotDeleteHasRelationsException;
use App\Models\Brands;
use App\Repositories\Brand\BrandRepositoryInterface;
use App\Utility;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BrandService implements BrandServiceInterface
{
    public function __construct(
        private BrandRepositoryInterface $brandRepository
    ) {}

    public function getAll(Request $request)
    {
        return $this->brandRepository->getAll($request);
    }

    public function findById(int|string $id): ?Brands
    {
        return $this->brandRepository->findById($id);
    }

    public function findByIds(array $ids): Collection
    {
        return $this->brandRepository->findByIds($ids);
    }

    public function create(Request $request): Brands
    {
        $data = $request->validated();

        DB::beginTransaction();
        try {
            if ($request->hasFile('logo')) {
                $data['logo'] = Utility::storeUploadedFile($request->file('logo'), 'brands');
            }

            $brand = $this->brandRepository->create($data);
            DB::commit();

            return $brand->loadCount('products');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function update(int|string $id, Request $request): Brands
    {
        $brand = $this->brandRepository->findById($id);
        if (! $brand) {
            throw new ModelNotFoundException('Brand not found');
        }

        $data = $request->validated();

        DB::beginTransaction();
        try {
            if ($request->hasFile('logo')) {
                Utility::fileDelete($brand->logo);
                $data['logo'] = Utility::storeUploadedFile($request->file('logo'), 'brands');
            }

            $brand = $this->brandRepository->update($brand, $data);
            DB::commit();

            return $brand->loadCount('products');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int|string $id, Request $request): bool
    {
        $brand = $this->brandRepository->findById($id);
        if (! $brand) {
            return false;
        }

        if ($brand->products()->exists()) {
            throw new CannotDeleteHasRelationsException(
                'Cannot delete: this brand has products. Please delete or reassign the products first.'
            );
        }

        Utility::fileDelete($brand->logo);

        return $this->brandRepository->delete($id);
    }

    public function bulkDelete(array $ids, Request $request): int
    {
        $brands = $this->brandRepository->findByIds($ids);

        $withProducts = [];
        foreach ($brands as $brand) {
            if ($brand->products()->exists()) {
                $withProducts[] = $brand->brand_name;
            }
        }

        if ($withProducts !== []) {
            $names = implode(', ', array_slice($withProducts, 0, 5));
            if (count($withProducts) > 5) {
                $names .= ' and ' . (count($withProducts) - 5) . ' more';
            }

            throw new CannotDeleteHasRelationsException(
                'Cannot delete: the following brands have products: ' . $names
            );
        }

        foreach ($brands as $brand) {
            Utility::fileDelete($brand->logo);
        }

        return $this->brandRepository->bulkDelete($ids);
    }
}

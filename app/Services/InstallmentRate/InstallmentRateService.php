<?php

declare(strict_types=1);

namespace App\Services\InstallmentRate;

use App\Models\InstallmentRate;
use App\Repositories\InstallmentRate\InstallmentRateRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InstallmentRateService implements InstallmentRateServiceInterface
{
    public function __construct(
        private InstallmentRateRepositoryInterface $installmentRateRepository
    ) {}

    public function getAll(Request $request)
    {
        return $this->installmentRateRepository->getAll($request);
    }

    public function findById(int|string $id): ?InstallmentRate
    {
        return $this->installmentRateRepository->findById($id);
    }

    public function findByIds(array $ids): Collection
    {
        return $this->installmentRateRepository->findByIds($ids);
    }

    public function create(Request $request): InstallmentRate
    {
        $validated = $request->validated();
        $data = [
            'month_option' => $validated['installment_month'],
            'rate' => $validated['installment_rate'],
        ];

        DB::beginTransaction();
        try {
            $installmentRate = $this->installmentRateRepository->create($data);
            DB::commit();

            return $installmentRate;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function update(int|string $id, Request $request): InstallmentRate
    {
        $installmentRate = $this->installmentRateRepository->findById($id);
        if (! $installmentRate) {
            throw new ModelNotFoundException('Installment plan not found');
        }

        $validated = $request->validated();
        $data = [
            'month_option' => $validated['installment_month'],
            'rate' => $validated['installment_rate'],
        ];

        DB::beginTransaction();
        try {
            $installmentRate = $this->installmentRateRepository->update($installmentRate, $data);
            DB::commit();

            return $installmentRate;
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int|string $id, Request $request): bool
    {
        $installmentRate = $this->installmentRateRepository->findById($id);
        if (! $installmentRate) {
            return false;
        }

        return $this->installmentRateRepository->delete($id);
    }

    public function bulkDelete(array $ids, Request $request): int
    {
        return $this->installmentRateRepository->bulkDelete($ids);
    }
}

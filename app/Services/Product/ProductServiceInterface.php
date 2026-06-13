<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Models\Product;
use App\Support\ExcelImportResult;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

interface ProductServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Product;

    public function create(Request $request): Product;

    public function update(int|string $id, Request $request): Product;

    public function delete(int|string $id): bool;

    public function export(): BinaryFileResponse;

    public function template(): BinaryFileResponse;

    public function import(UploadedFile $file): ExcelImportResult;
}

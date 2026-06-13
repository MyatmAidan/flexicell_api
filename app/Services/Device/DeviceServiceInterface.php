<?php

declare(strict_types=1);

namespace App\Services\Device;

use App\Models\Device;
use App\Support\ExcelImportResult;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

interface DeviceServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Device;

    public function create(Request $request): Device;

    public function update(int|string $id, Request $request): Device;

    public function delete(int|string $id): bool;

    public function export(): BinaryFileResponse;

    public function template(): BinaryFileResponse;

    public function import(UploadedFile $file): ExcelImportResult;
}

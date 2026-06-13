<?php

declare(strict_types=1);

namespace App\Services\PhoneModel;

use App\Models\Phone_model;
use App\Support\ExcelImportResult;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

interface PhoneModelServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Phone_model;

    public function create(Request $request): Phone_model;

    public function update(int|string $id, Request $request): Phone_model;

    public function delete(int|string $id): bool;

    public function export(): BinaryFileResponse;

    public function template(): BinaryFileResponse;

    public function import(UploadedFile $file): ExcelImportResult;
}

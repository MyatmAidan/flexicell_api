<?php

declare(strict_types=1);

namespace App\Services\Installment;

use App\Models\Installment;
use App\Models\InstallmentPayment;
use Illuminate\Http\Request;

interface InstallmentServiceInterface
{
    public function getAll(Request $request);

    public function findById(int|string $id): ?Installment;

    public function markPaid(int|string $paymentId): InstallmentPayment;
}

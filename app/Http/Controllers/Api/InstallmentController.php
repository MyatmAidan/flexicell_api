<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\InstallmentResource;
use App\Services\Installment\InstallmentServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InstallmentController extends Controller
{
    public function __construct(
        private InstallmentServiceInterface $installmentService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'installments.view');
        $paginator = $this->installmentService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            InstallmentResource::class,
            'Installments retrieved successfully.'
        );
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->requirePermission($request, 'installments.view');
        $installment = $this->installmentService->findById($id);

        if (! $installment) {
            return ApiResponse::notFound('Installment not found');
        }

        return ApiResponse::success(
            InstallmentResource::make($installment),
            'Installment retrieved successfully.'
        );
    }

    public function markPaid(Request $request, string $paymentId): JsonResponse
    {
        $this->requirePermission($request, 'installments.update');

        try {
            $payment = $this->installmentService->markPaid($paymentId);
        } catch (ValidationException $e) {
            return ApiResponse::validationError(
                $e->errors(),
                $e->getMessage() ?: 'Payment could not be marked as paid.'
            );
        }

        return ApiResponse::success(
            [
                'id' => $payment->id,
                'status' => $payment->status,
                'paid_date' => $payment->paid_date?->toDateString(),
                'installment_id' => $payment->installment_id,
            ],
            'Payment marked as paid.'
        );
    }
}

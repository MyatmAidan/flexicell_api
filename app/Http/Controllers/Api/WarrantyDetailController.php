<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\WarrantyDetailResource;
use App\Services\WarrantyDetail\WarrantyDetailServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarrantyDetailController extends Controller
{
    public function __construct(
        private WarrantyDetailServiceInterface $warrantyDetailService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'warranty_detail.view');
        $paginator = $this->warrantyDetailService->getAll($request);

        return ApiResponse::withPagination(
            $paginator,
            WarrantyDetailResource::class,
            'Warranty details retrieved successfully.'
        );
    }
}

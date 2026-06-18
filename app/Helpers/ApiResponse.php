<?php

namespace App\Helpers;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class ApiResponse
{
    public static function success($data = null, string $message = 'Success', int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function successWithMeta(
        mixed $data,
        array $meta,
        string $message = 'Success',
        int $code = 200
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ], $code);
    }

    public static function error(string $message = 'Error', int $code = 400, $errors = null): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    public static function created($data = null, string $message = 'Resource created successfully'): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function updated($data = null, string $message = 'Resource updated successfully'): JsonResponse
    {
        return self::success($data, $message, 200);
    }

    public static function deleted(string $message = 'Resource deleted successfully'): JsonResponse
    {
        return self::success(null, $message, 200);
    }

    public static function notFound(string $message = 'Resource not found'): JsonResponse
    {
        return self::error($message, 404);
    }

    public static function conflict(string $message = 'Cannot delete: this record has related data.', int $code = 409): JsonResponse
    {
        return self::error($message, $code);
    }

    public static function unauthorized(string $message = 'Unauthorized'): JsonResponse
    {
        return self::error($message, 401);
    }

    public static function forbidden(string $message = 'Forbidden'): JsonResponse
    {
        return self::error($message, 403);
    }

    public static function validationError($errors, string $message = 'Validation failed'): JsonResponse
    {
        return self::error($message, 422, $errors);
    }

    public static function serverError(string $message = 'Internal server error'): JsonResponse
    {
        return self::error($message, 500);
    }

    public static function badRequest(string $message = 'Bad request'): JsonResponse
    {
        return self::error($message, 400);
    }

    public static function withPagination($query, $resource, $message = 'Data retrieved successfully')
    {
        if ($query instanceof Collection) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $resource::collection($query),
            ], 200);
        }

        if (! $query instanceof Paginator) {
            return self::success($resource::collection(collect($query)), $message);
        }

        $data = $query->items();

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resource::collection($data),
            'meta' => [
                'current_page' => $query->currentPage(),
                'from' => $query->firstItem(),
                'last_page' => $query->lastPage(),
                'per_page' => $query->perPage(),
                'to' => $query->lastItem(),
                'total' => $query->total(),
            ],
        ], 200);
    }
}

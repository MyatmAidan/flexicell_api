<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class Utility
{
    public static function applySearch(
        Request $request,
        Builder|QueryBuilder $query,
        array $searchFields
    ) {
        if ($request->filled('search') && ! empty($searchFields)) {
            $search = $request->search;
            $query->where(function ($q) use ($searchFields, $search) {
                foreach ($searchFields as $field) {
                    $q->orWhere(function ($subQuery) use ($field, $search) {
                        self::applySearchField($subQuery, $field, $search);
                    });
                }
            });
        }

        return $query;
    }

    /**
     * Apply a single search field, supporting nested relationship paths.
     */
    private static function applySearchField(
        Builder|QueryBuilder $query,
        string $field,
        string $search
    ): void {
        if (str_contains($field, '.')) {
            [$relationship, $rest] = explode('.', $field, 2);
            $query->whereHas($relationship, function ($relQuery) use ($rest, $search) {
                self::applySearchField($relQuery, $rest, $search);
            });

            return;
        }

        $query->where($field, 'like', "%{$search}%");
    }

    public static function applySearchDateBetween(
        Request $request,
        Builder|QueryBuilder $query,
        string $searchField
    ) {
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween($searchField, [
                Carbon::parse($request->start_date)->startOfDay(),
                Carbon::parse($request->end_date)->endOfDay(),
            ]);
        } elseif ($request->filled('start_date')) {
            $query->where($searchField, '>=', Carbon::parse($request->start_date)->startOfDay());
        } elseif ($request->filled('end_date')) {
            $query->where($searchField, '<=', Carbon::parse($request->end_date)->endOfDay());
        }

        return $query;
    }

    public static function applySort(
        Request $request,
        Builder|QueryBuilder $query,
        array $allowedSortBy,
        string $defaultSortBy,
        array $allowedSortDir = ['asc', 'desc'],
        string $defaultSortDir = 'desc'
    ) {
        $sortBy = $request->input('sort_by', $defaultSortBy);
        $sortDir = $request->input('sort_dir', $defaultSortDir);
        if (! in_array($sortBy, $allowedSortBy, true)) {
            $sortBy = $defaultSortBy;
        }
        if (! in_array($sortDir, $allowedSortDir, true)) {
            $sortDir = $defaultSortDir;
        }

        return $query->orderBy($sortBy, $sortDir);
    }

    public static function applyFilter(
        Request $request,
        Builder|QueryBuilder $query,
        array $filterableFields
    ) {
        foreach ($filterableFields as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        return $query;
    }

    public static function applyLatestTimestamp(
        Request $request,
        Builder|QueryBuilder $query,
        string $column = 'updated_at'
    ) {
        if ($request->filled('latest_timestamp')) {
            if ($query instanceof Builder && method_exists($query->getModel(), 'getDeletedAtColumn')) {
                $query->withTrashed();
            }
            $ts = Carbon::parse($request->input('latest_timestamp'));
            $query->where($column, '>', $ts);
        }

        return $query;
    }

    public static function applyPagination(
        Request $request,
        Builder|QueryBuilder $query,
        int $defaultPerPage = 15
    ) {
        if ($request->boolean('no-pagination') || ($request->has('pagination') && filter_var($request->input('pagination'), FILTER_VALIDATE_BOOLEAN) === false)) {
            return $query->get();
        }
        $perPage = $request->input('per_page', $defaultPerPage);

        return $query->paginate($perPage);
    }

    public static function storeUploadedFile($file, string $directory): string
    {
        return $file->store($directory, 'public');
    }

    public static function fileDelete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}

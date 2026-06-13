<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function requirePermission(Request $request, string $permission, string $guard = 'web'): void
    {
        if (! $request->user()->checkPermissionTo($permission, $guard)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }
}

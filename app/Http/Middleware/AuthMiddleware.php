<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $apiToken = $request->header('X-API-Token')
            ?? $request->bearerToken()
            ?? $request->header('Authorization');

        if ($apiToken && str_starts_with($apiToken, 'Bearer ')) {
            $apiToken = substr($apiToken, 7);
        }

        if ($apiToken) {
            $token = PersonalAccessToken::findToken($apiToken);
            if ($token) {
                if ($token->expires_at && $token->expires_at->isPast()) {
                    return ApiResponse::unauthorized('Token has expired. Please login again.');
                }

                $expirationMinutes = (int) (config('sanctum.expiration') ?? 120);
                $token->expires_at = now()->addMinutes($expirationMinutes);
                $token->last_used_at = now();
                $token->save();

                $user = $token->tokenable;
                if (! $user) {
                    return ApiResponse::unauthorized('Unauthenticated. User not found for token.');
                }

                if ((int) $user->status !== User::STATUS_ACTIVE) {
                    return ApiResponse::forbidden('Your account has been disabled. Please contact your administrator.');
                }

                $user->load(['permissions', 'roles.permissions']);
                $request->setUserResolver(fn () => $user);
                $user->withAccessToken($token);

                return $next($request);
            }
        }

        return ApiResponse::unauthorized('Unauthenticated.');
    }
}

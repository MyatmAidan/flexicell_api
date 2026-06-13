<?php

use App\Helpers\ApiResponse;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\SetLocaleMiddleware;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('telegram:daily-sales-summary')->dailyAt('21:00');
        $schedule->command('telegram:daily-stock-report')->dailyAt('21:00');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'custom.auth' => AuthMiddleware::class,
            'set.locale' => SetLocaleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, $request) {
            if ($request->is('api/*')) {
                if ($e instanceof ValidationException) {
                    return ApiResponse::validationError($e->errors(), 'The given data was invalid.');
                }
                if ($e instanceof AuthenticationException) {
                    return ApiResponse::unauthorized($e->getMessage() ?: 'Unauthenticated.');
                }
                if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
                    return ApiResponse::forbidden($e->getMessage() ?: 'This action is unauthorized.');
                }
                if ($e instanceof NotFoundHttpException) {
                    return ApiResponse::notFound($e->getMessage() ?: 'API endpoint not found.');
                }
                if ($e instanceof ModelNotFoundException) {
                    $model = class_basename($e->getModel());

                    return ApiResponse::notFound("{$model} not found.");
                }
                if ($e instanceof QueryException) {
                    $message = config('app.debug') ? $e->getMessage() : 'A database error occurred.';

                    return ApiResponse::serverError($message);
                }
                if ($e instanceof MethodNotAllowedHttpException) {
                    return ApiResponse::error('Method not allowed.', 405);
                }
                if ($e instanceof ThrottleRequestsException) {
                    return ApiResponse::error('Too many requests. Please try again later.', 429);
                }
                if ($e instanceof HttpException) {
                    return ApiResponse::error(
                        $e->getMessage() ?: 'HTTP error occurred.',
                        $e->getStatusCode()
                    );
                }

                $statusCode = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
                $message = $e->getMessage() ?: 'An error occurred';

                return response()->json([
                    'success' => false,
                    'message' => $message,
                ] + (config('app.debug') ? [
                    'exception' => get_class($e),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ] : []), $statusCode);
            }
        });
    })->create();

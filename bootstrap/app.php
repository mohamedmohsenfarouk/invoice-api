<?php

use App\Exceptions\ContractNotActiveException;
use App\Exceptions\InsufficientBalanceException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ContractNotActiveException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        });

        $exceptions->render(function (InsufficientBalanceException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
        });

        $exceptions->render(function (UniqueConstraintViolationException $e, Request $request) {
            if ($request->expectsJson()) {
                $message = 'A record with this value already exists.';
                if (str_contains($e->getMessage(), 'invoice_number')) {
                    $message = 'An invoice for this period already exists or the generated invoice number is in use.';
                }
                return response()->json(['message' => $message], 409);
            }
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage() ?: 'You are not authorized to perform this action.'], 403);
            }
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if ($request->expectsJson()) {
                $message = match (true) {
                    str_contains($e->getModel(), 'Invoice') => 'The requested invoice was not found.',
                    str_contains($e->getModel(), 'Contract') => 'The requested contract was not found.',
                    str_contains($e->getModel(), 'Payment') => 'The requested payment was not found.',
                    default => 'The requested resource was not found.',
                };
                return response()->json(['message' => $message], 404);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson()) {
                $message = $e->getMessage();
                if (str_contains($message, 'No query results for model')) {
                    $previous = $e->getPrevious();
                    if ($previous instanceof ModelNotFoundException) {
                        $message = match (true) {
                            str_contains($previous->getModel(), 'Invoice') => 'The requested invoice was not found.',
                            str_contains($previous->getModel(), 'Contract') => 'The requested contract was not found.',
                            str_contains($previous->getModel(), 'Payment') => 'The requested payment was not found.',
                            default => 'The requested resource was not found.',
                        };
                    } else {
                        $message = 'The requested resource was not found.';
                    }
                }
                if (! $message) {
                    $message = 'Resource not found.';
                }
                return response()->json(['message' => $message], 404);
            }
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Validation failed. Please check the errors and try again.',
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->expectsJson() && $e->getStatusCode() >= 400) {
                return response()->json([
                    'message' => $e->getMessage() ?: 'An error occurred.',
                ], $e->getStatusCode());
            }
        });

        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->expectsJson() && ! config('app.debug')) {
                return response()->json(['message' => 'An unexpected error occurred.'], 500);
            }
        });
    })->create();

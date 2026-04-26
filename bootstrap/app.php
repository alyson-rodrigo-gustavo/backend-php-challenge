<?php

use App\Exceptions\AlreadyExistsException;
use App\Exceptions\ConflictException;
use App\Exceptions\ExternalServiceException;
use App\Exceptions\NotFoundException;
use App\Support\ApiErrorResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'jwt.auth' => \App\Http\Middleware\JwtMiddleware::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $renderError = function (
            Request $request,
            string $message,
            int $status,
            ?string $error = null,
            ?array $details = null,
            string $detailsKey = 'details'
        ) {
            return ApiErrorResponse::make($message, $request->path(), $status, $error, $details, $detailsKey);
        };

        $isUniqueConstraintViolation = function (QueryException $exception): bool {
            $sqlState = $exception->errorInfo[0] ?? null;

            if (in_array($sqlState, ['23000', '23505'], true)) {
                return true;
            }

            return str_contains(strtolower($exception->getMessage()), 'unique');
        };

        $exceptions->renderable(function (ValidationException $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                return $renderError(
                    $request,
                    'Os dados informados são inválidos.',
                    422,
                    'Unprocessable Entity',
                    $e->errors(),
                    'errors'
                );
            }
        });

        $exceptions->renderable(function (ModelNotFoundException $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                return $renderError($request, 'Recurso não encontrado.', 404, 'Not Found');
            }
        });

        $exceptions->renderable(function (AlreadyExistsException $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                return $renderError($request, $e->getMessage(), 409, 'Conflict');
            }
        });

        $exceptions->renderable(function (ConflictException $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                return $renderError($request, $e->getMessage(), 409, 'Conflict');
            }
        });

        $exceptions->renderable(function (NotFoundException $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                return $renderError($request, $e->getMessage(), 404, 'Not Found');
            }
        });

        $exceptions->renderable(function (AuthenticationException $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                return $renderError($request, $e->getMessage(), 401, 'Unauthorized');
            }
        });

        $exceptions->renderable(function (AuthorizationException $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                return $renderError($request, $e->getMessage(), 403, 'Forbidden');
            }
        });

        $exceptions->renderable(function (ExternalServiceException $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                $status = $e->getCode() >= 400 ? $e->getCode() : 503;

                return $renderError($request, $e->getMessage(), $status);
            }
        });

        $exceptions->renderable(function (QueryException $e, Request $request) use ($renderError, $isUniqueConstraintViolation) {
            if ($request->expectsJson() && $isUniqueConstraintViolation($e)) {
                return $renderError($request, 'Conflito de dados: registro duplicado.', 409, 'Conflict');
            }
        });

        $exceptions->renderable(function (HttpExceptionInterface $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                $status = $e->getStatusCode();
                $message = $e->getMessage() ?: match ($status) {
                    401 => 'Não autenticado.',
                    403 => 'Acesso negado.',
                    404 => 'Recurso não encontrado.',
                    default => 'Erro na requisição.',
                };

                return $renderError($request, $message, $status);
            }
        });

        $exceptions->renderable(function (\Throwable $e, Request $request) use ($renderError) {
            if ($request->expectsJson()) {
                Log::error('Unhandled API exception', [
                    'path' => $request->path(),
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                ]);

                return $renderError($request, 'Ocorreu um erro interno.', 500, 'Internal Server Error');
            }
        });
    })
    ->create();

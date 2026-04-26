<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ApiErrorResponse
{
    public static function make(
        string $message,
        string $path,
        int $status,
        ?string $error = null,
        ?array $details = null,
        string $detailsKey = 'details'
    ): JsonResponse {
        $payload = [
            'message' => $message,
            'path' => '/' . ltrim($path, '/'),
            'status' => $status,
            'error' => $error ?? Response::$statusTexts[$status] ?? 'Error',
            'timestamp' => now()->toIso8601String(),
        ];

        if ($details !== null) {
            $payload[$detailsKey] = $details;
        }

        return response()->json($payload, $status);
    }
}

<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class ApiResponse
{
    /**
     * Return a standardized success response.
     */
    public static function success(mixed $data = null, array $meta = [], int $status = 200): JsonResponse
    {
        $defaultMeta = [
            'timestamp' => Carbon::now()->toIso8601String(),
            'version'   => 'v1.0',
        ];

        return response()->json([
            'success' => true,
            'data'    => $data,
            'meta'    => array_merge($defaultMeta, $meta),
            'error'   => null,
        ], $status);
    }

    /**
     * Return a standardized error response.
     */
    public static function error(string $code, string $message, mixed $details = null, int $status = 400, array $meta = []): JsonResponse
    {
        $defaultMeta = [
            'timestamp' => Carbon::now()->toIso8601String(),
            'version'   => 'v1.0',
        ];

        return response()->json([
            'success' => false,
            'data'    => null,
            'meta'    => array_merge($defaultMeta, $meta),
            'error'   => [
                'code'    => $code,
                'message' => $message,
                'details' => $details ?: (object)[],
            ],
        ], $status);
    }
}

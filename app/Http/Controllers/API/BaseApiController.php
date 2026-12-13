<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

abstract class BaseApiController extends Controller
{
    /**
     * Cache JSON-serializable arrays so file/database/redis drivers work safely with serializable_classes=false.
     */
    protected function rememberResource(string $resource, string $suffix, callable $callback, int $minutes = self::CACHE_TTL_MINUTES): mixed
    {
        $version = (int) Cache::get("cache_ver:{$resource}", 1);
        $key = "{$resource}:v{$version}:{$suffix}";

        return Cache::remember($key, now()->addMinutes($minutes), function () use ($callback) {
            $result = $callback();

            if ($result === null) {
                return null;
            }

            return json_decode(json_encode($result), true);
        });
    }

    /**
     * Return a standardized JSON response containing data.
     */
    protected function successResponse(mixed $data, string $message, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'message' => $message,
        ], $status);
    }

    /**
     * Return a standardized JSON response without a data payload (e.g., delete/logout).
     */
    protected function messageResponse(string $message, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
        ], $status);
    }

    /**
     * Return a standardized JSON error response without a data payload.
     */
    protected function errorResponse(string $message, int $status = 404, ?array $errors = null): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}

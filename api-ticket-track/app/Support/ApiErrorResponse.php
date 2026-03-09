<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiErrorResponse
{
    public static function make(
        Request $request,
        int $status,
        string $code,
        string $message,
        array $errors = [],
    ): JsonResponse {
        $payload = [
            'message' => $message,
            'code' => $code,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        $requestId = $request->header('X-Request-Id');
        if (is_string($requestId) && trim($requestId) !== '') {
            $payload['request_id'] = $requestId;
        }

        return response()->json($payload, $status);
    }
}

<?php

namespace App\Support;

use Illuminate\Http\Exceptions\HttpResponseException;

class ApiErrorResponseException extends HttpResponseException
{
    public static function fromPayload(
        int $status,
        string $code,
        string $message,
        array $errors = [],
    ): self {
        return new self(
            ApiErrorResponse::make(
                request: request(),
                status: $status,
                code: $code,
                message: $message,
                errors: $errors,
            ),
        );
    }
}

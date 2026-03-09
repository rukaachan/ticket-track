<?php

namespace App\Http\Requests;

use App\Support\ApiErrorResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class ApiFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiErrorResponse::make(
                request: $this,
                status: 422,
                code: $this->validationErrorCode(),
                message: $this->validationErrorMessage(),
                errors: $validator->errors()->toArray(),
            ),
        );
    }

    protected function validationErrorCode(): string
    {
        return 'VALIDATION_FAILED';
    }

    protected function validationErrorMessage(): string
    {
        return 'Periksa input Anda lalu coba lagi.';
    }
}

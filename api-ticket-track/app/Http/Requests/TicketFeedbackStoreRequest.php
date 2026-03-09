<?php

namespace App\Http\Requests;

class TicketFeedbackStoreRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ];
    }

    protected function validationErrorMessage(): string
    {
        return 'Periksa penilaian yang dikirim.';
    }
}

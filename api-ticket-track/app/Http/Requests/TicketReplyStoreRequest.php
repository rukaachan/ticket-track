<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class TicketReplyStoreRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'content' => 'required|string',
            'status' => [
                Rule::prohibitedIf(auth()->user()?->role !== 'admin'),
                'nullable',
                Rule::in(['open', 'onprogress', 'resolved', 'rejected']),
            ],
        ];
    }
}

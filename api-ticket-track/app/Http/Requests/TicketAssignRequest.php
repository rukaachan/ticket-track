<?php

namespace App\Http\Requests;

class TicketAssignRequest extends ApiFormRequest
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
            'assignee_id' => 'nullable|integer|exists:users,id',
        ];
    }

    public function messages(): array
    {
        return [
            'assignee_id.exists' => 'Pilih admin penanggung jawab yang valid.',
        ];
    }

    protected function validationErrorMessage(): string
    {
        return 'Pilih admin penanggung jawab yang valid.';
    }
}

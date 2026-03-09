<?php

namespace App\Http\Requests;

class TicketViewStoreRequest extends ApiFormRequest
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
            'name' => 'required|string|max:80',
            'filters' => 'required|array',
            'filters.search' => 'nullable|string|max:255',
            'filters.status' => 'nullable|in:open,onprogress,resolved,rejected',
            'filters.priority' => 'nullable|in:low,medium,high',
            'filters.created_from' => 'nullable|date',
            'filters.created_to' => 'nullable|date',
            'filters.assigned_to' => 'nullable',
            'filters.escalated' => 'nullable',
            'filters.sort_by' => 'nullable|in:created_at,updated_at,priority,status',
            'filters.sort_direction' => 'nullable|in:asc,desc',
        ];
    }

    protected function validationErrorMessage(): string
    {
        return 'Periksa saved view yang dikirim.';
    }
}

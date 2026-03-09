<?php

namespace App\Http\Requests;

class TicketAttachmentUploadRequest extends ApiFormRequest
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
            'file' => ['required', 'file', 'max:5120', 'mimes:pdf,xls,xlsx,csv,ods,png,jpg,jpeg'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Mohon pilih file yang akan diunggah.',
            'file.file' => 'Mohon pilih file yang valid.',
            'file.max' => 'Ukuran file maksimal 5 MB',
            'file.mimes' => 'Format file tidak didukung',
        ];
    }

    protected function validationErrorMessage(): string
    {
        return 'Mohon periksa file yang diunggah.';
    }
}

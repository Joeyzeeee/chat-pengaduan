<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaf() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'alasan_ditolak' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan_ditolak.required' => 'Alasan penolakan wajib diisi.',
            'alasan_ditolak.min' => 'Alasan penolakan minimal 5 karakter.',
            'alasan_ditolak.max' => 'Alasan penolakan maksimal 500 karakter.',
        ];
    }
}

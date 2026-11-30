<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'skor' => ['required', 'integer', 'between:1,5'],
            'ulasan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'skor.required' => 'Skor rating wajib dipilih (1–5).',
            'skor.between' => 'Skor rating harus antara 1 sampai 5.',
            'ulasan.max' => 'Ulasan maksimal 500 karakter.',
        ];
    }
}

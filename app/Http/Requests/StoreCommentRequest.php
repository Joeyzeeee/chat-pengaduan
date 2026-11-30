<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'isi' => ['required', 'string', 'min:2', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'isi.required' => 'Isi komentar tidak boleh kosong.',
            'isi.min' => 'Komentar minimal 2 karakter.',
            'isi.max' => 'Komentar maksimal 1000 karakter.',
        ];
    }
}

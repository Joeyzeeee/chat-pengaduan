<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isTeknisi() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
            'photos' => ['required', 'array', 'min:1', 'max:2'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan.required' => 'Catatan penyelesaian wajib diisi.',
            'catatan.min' => 'Catatan penyelesaian minimal 5 karakter.',
            'catatan.max' => 'Catatan penyelesaian maksimal 1000 karakter.',
            'photos.required' => 'Minimal 1 foto bukti penyelesaian wajib diunggah.',
            'photos.min' => 'Minimal 1 foto bukti penyelesaian wajib diunggah.',
            'photos.max' => 'Maksimal 2 foto bukti yang dapat diunggah.',
            'photos.*.image' => 'File bukti harus berupa gambar.',
            'photos.*.mimes' => 'Format foto bukti harus JPG atau PNG.',
            'photos.*.mimetypes' => 'Tipe MIME foto bukti harus JPG atau PNG.',
            'photos.*.max' => 'Ukuran setiap foto bukti maksimal 2 MB.',
        ];
    }
}

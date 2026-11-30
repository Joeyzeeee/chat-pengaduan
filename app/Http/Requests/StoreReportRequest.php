<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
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
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')->where('aktif', true)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('aktif', true)],
            'deskripsi' => ['required', 'string', 'min:10', 'max:1000'],
            'prioritas_usulan' => ['required', Rule::in(Report::PRIORITIES)],
            'photos' => ['nullable', 'array', 'max:2'],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'location_id.required' => 'Lokasi gedung dan ruang wajib dipilih.',
            'location_id.exists' => 'Lokasi yang dipilih tidak tersedia atau tidak aktif.',
            'category_id.required' => 'Kategori kerusakan wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak tersedia atau tidak aktif.',
            'deskripsi.required' => 'Deskripsi kerusakan wajib diisi.',
            'deskripsi.min' => 'Deskripsi minimal 10 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 1000 karakter.',
            'prioritas_usulan.required' => 'Usulan prioritas wajib dipilih.',
            'prioritas_usulan.in' => 'Usulan prioritas tidak valid.',
            'photos.max' => 'Maksimal 2 foto yang dapat diunggah.',
            'photos.*.image' => 'File harus berupa gambar.',
            'photos.*.mimes' => 'Format foto harus JPG atau PNG.',
            'photos.*.mimetypes' => 'Tipe MIME foto harus JPG atau PNG.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
        ];
    }
}

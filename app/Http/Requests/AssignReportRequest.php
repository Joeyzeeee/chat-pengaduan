<?php

namespace App\Http\Requests;

use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignReportRequest extends FormRequest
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
            'prioritas' => ['required', Rule::in(Report::PRIORITIES)],
            'teknisi_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('peran', User::ROLE_TEKNISI)->where('aktif', true),
            ],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prioritas.required' => 'Prioritas wajib ditetapkan oleh staf.',
            'prioritas.in' => 'Prioritas tidak valid.',
            'teknisi_id.required' => 'Teknisi wajib dipilih.',
            'teknisi_id.exists' => 'Teknisi tidak ditemukan atau sedang nonaktif.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}

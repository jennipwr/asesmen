<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanLatihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $mahasiswa = $this->user()?->mahasiswa()->first();
        $percobaan = $this->route('percobaan');

        abort_unless(
            $mahasiswa && $mahasiswa->nrp === $percobaan->nrp_mahasiswa,
            404
        );

        return true;
    }

    public function rules(): array
    {
        return [
            'aksi' => ['required', Rule::in(['sementara', 'selesai'])],
            'jawaban' => ['nullable', 'array'],
            'jawaban.*' => ['nullable', Rule::in(['A', 'B', 'C', 'D', 'E'])],
            'keyakinan' => ['nullable', 'array'],
            'keyakinan.*' => ['nullable', 'integer', 'between:1,3'],
        ];
    }
}

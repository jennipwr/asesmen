<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanLatihanRequest extends FormRequest
{
    public const BATAS_URAIAN = 20000;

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
            'jawaban_teks' => ['nullable', 'array'],
            'jawaban_teks.*' => ['nullable', 'string', 'max:' . self::BATAS_URAIAN],
            'keyakinan' => ['nullable', 'array'],
            'keyakinan.*' => ['nullable', 'integer', 'between:1,3'],
        ];
    }
    public function messages(): array
    {
        return [
            'jawaban_teks.*.max' => 'Jawaban uraian maksimal :max karakter. Silakan periksa jawaban yang ditandai.',
            'jawaban_teks.*.string' => 'Jawaban uraian harus berupa teks.',
        ];
    }
}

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
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty() || $this->input('aksi') !== 'selesai') {
                return;
            }

            $percobaan = $this->route('percobaan');
            foreach ($percobaan->soalPercobaan as $soal) {
                $id = $soal->getKey();
                if ($soal->tipe_soal_snapshot === 'uraian') {
                    $lengkap = trim((string) $this->input('jawaban_teks.' . $id)) !== '';
                } else {
                    $label = $this->input('jawaban.' . $id);
                    $opsi = collect($soal->opsi_snapshot)->pluck('label_opsi')->all();
                    $lengkap = in_array($label, $opsi, true)
                        && in_array((int) $this->input('keyakinan.' . $id), [1, 2, 3], true);
                }

                if (!$lengkap) {
                    $validator->errors()->add('jawaban.' . $id, 'Lengkapi seluruh jawaban dan tingkat keyakinan sebelum mengumpulkan latihan.');
                    return;
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'jawaban_teks.*.max' => 'Jawaban uraian maksimal :max karakter. Silakan periksa jawaban yang ditandai.',
            'jawaban_teks.*.string' => 'Jawaban uraian harus berupa teks.',
        ];
    }
}

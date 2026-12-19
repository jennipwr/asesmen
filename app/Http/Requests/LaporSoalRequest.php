<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaporSoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $mahasiswa = $this->user()?->mahasiswa()->first();
        $soalPercobaan = $this->route('soalPercobaan');

        abort_unless(
            $mahasiswa && $mahasiswa->nrp === $soalPercobaan->percobaan->nrp_mahasiswa,
            404
        );

        abort_unless($soalPercobaan->percobaan->status_percobaan === 'selesai', 409);

        return true;
    }

    public function rules(): array
    {
        return [
            'kategori' => [
                'required',
                Rule::in([
                    'kunci_salah',
                    'soal_ambigu',
                    'opsi_bermasalah',
                    'tidak_sesuai_materi',
                    'gambar_bermasalah',
                    'lainnya',
                ]),
            ],
            'alasan_laporan' => ['required', 'string', 'max:5000'],
        ];
    }
}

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

        abort_unless(
            in_array($soalPercobaan->percobaan->status_percobaan, ['dikerjakan', 'selesai'], true),
            409
        );

        return true;
    }

    public function rules(): array
    {
        $soal = $this->route('soalPercobaan');
        $kategori = ['soal_ambigu', 'tidak_sesuai_materi', 'lainnya'];

        if ($soal->tipe_soal_snapshot !== 'uraian') {
            $kategori = array_merge($kategori, ['kunci_salah', 'opsi_bermasalah']);
        }

        return [
            'kategori' => [
                'required',
                Rule::in($kategori),
            ],
            'alasan_laporan' => ['required', 'string', 'max:5000'],
        ];
    }
}

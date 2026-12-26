<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanMahasiswa extends Model
{
    protected $table = 'jawaban_mahasiswa';

    protected $primaryKey = 'id_jawaban';

    protected $fillable = [
        'id_soal_percobaan',
        'id_opsi_dipilih',
        'jawaban_dipilih_snapshot',
        'is_benar',
        'tingkat_keyakinan',
        'jawaban_teks',
        'skor_normalisasi',
        'detail_rubrik_json',
        'umpan_balik',
        'status_penilaian',
    ];

    protected function casts(): array
    {
        return [
            'id_jawaban' => 'integer',
            'id_soal_percobaan' => 'integer',
            'id_opsi_dipilih' => 'integer',
            'is_benar' => 'boolean',
            'tingkat_keyakinan' => 'integer',
            'skor_normalisasi' => 'float',
            'detail_rubrik_json' => 'array',
        ];
    }

    public function skorFinalValid(): bool
    {
        return $this->status_penilaian === 'final'
            && $this->skor_normalisasi !== null
            && is_finite($this->skor_normalisasi)
            && $this->skor_normalisasi >= 0
            && $this->skor_normalisasi <= 1;
    }

    public function soalPercobaan(): BelongsTo
    {
        return $this->belongsTo(SoalPercobaan::class, 'id_soal_percobaan', 'id_soal_percobaan');
    }

    public function opsi(): BelongsTo
    {
        return $this->belongsTo(OpsiSoal::class, 'id_opsi_dipilih', 'id_opsi');
    }
}

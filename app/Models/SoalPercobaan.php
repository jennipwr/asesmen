<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SoalPercobaan extends Model
{
    protected $table = 'soal_percobaan';

    protected $primaryKey = 'id_soal_percobaan';

    protected $fillable = [
        'id_percobaan',
        'id_soal',
        'id_topik',
        'versi_soal_snapshot',
        'nomor_urut',
        'pertanyaan_snapshot',
        'opsi_snapshot',
        'jawaban_benar_snapshot',
        'penjelasan_snapshot',
        'metadata_soal_snapshot',
        'tipe_soal_snapshot',
        'rubrik_snapshot',
        'jawaban_acuan_snapshot',
        'alternatif_jawaban_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'id_soal_percobaan' => 'integer',
            'id_percobaan' => 'integer',
            'id_soal' => 'integer',
            'id_topik' => 'integer',
            'versi_soal_snapshot' => 'integer',
            'nomor_urut' => 'integer',
            'opsi_snapshot' => 'array',
            'metadata_soal_snapshot' => 'array',
            'rubrik_snapshot' => 'array',
        ];
    }

    public function percobaan(): BelongsTo
    {
        return $this->belongsTo(PercobaanAsesmen::class, 'id_percobaan', 'id_percobaan');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'id_soal', 'id_soal');
    }

    public function topik(): BelongsTo
    {
        return $this->belongsTo(TopikMateri::class, 'id_topik', 'id_topik');
    }

    public function jawaban(): HasOne
    {
        return $this->hasOne(JawabanMahasiswa::class, 'id_soal_percobaan', 'id_soal_percobaan');
    }
}

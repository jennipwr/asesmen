<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPerubahanHasil extends Model
{
    protected $table = 'riwayat_perubahan_hasil';

    protected $primaryKey = 'id_perubahan_hasil';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_percobaan',
        'id_perubahan_soal',
        'versi_hasil_sebelum',
        'versi_hasil_sesudah',
        'hasil_sebelum',
        'hasil_sesudah',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'id_perubahan_hasil' => 'integer',
            'id_percobaan' => 'integer',
            'id_perubahan_soal' => 'integer',
            'versi_hasil_sebelum' => 'integer',
            'versi_hasil_sesudah' => 'integer',
            'hasil_sebelum' => 'array',
            'hasil_sesudah' => 'array',
        ];
    }

    public function percobaan(): BelongsTo
    {
        return $this->belongsTo(PercobaanAsesmen::class, 'id_percobaan', 'id_percobaan');
    }

    public function perubahanSoal(): BelongsTo
    {
        return $this->belongsTo(RiwayatPerubahanSoal::class, 'id_perubahan_soal', 'id_perubahan_soal');
    }
}

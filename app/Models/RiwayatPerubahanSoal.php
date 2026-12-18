<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiwayatPerubahanSoal extends Model
{
    protected $table = 'riwayat_perubahan_soal';

    protected $primaryKey = 'id_perubahan_soal';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_soal',
        'id_pemeriksaan',
        'versi_sebelum',
        'versi_sesudah',
        'data_sebelum',
        'data_sesudah',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'id_perubahan_soal' => 'integer',
            'id_soal' => 'integer',
            'id_pemeriksaan' => 'integer',
            'versi_sebelum' => 'integer',
            'versi_sesudah' => 'integer',
            'data_sebelum' => 'array',
            'data_sesudah' => 'array',
        ];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'id_soal', 'id_soal');
    }

    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(PemeriksaanLaporanSoal::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }

    public function hasil(): HasMany
    {
        return $this->hasMany(RiwayatPerubahanHasil::class, 'id_perubahan_soal', 'id_perubahan_soal');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PemeriksaanLaporanSoal extends Model
{
    protected $table = 'pemeriksaan_laporan_soal';

    protected $primaryKey = 'id_pemeriksaan';

    protected $fillable = [
        'id_laporan',
        'pemeriksaan_ke',
        'status_pemeriksaan',
        'model_ai',
        'versi_prompt',
        'hasil_pemeriksaan',
        'confidence_ai',
        'rekomendasi_ai',
        'usulan_revisi',
        'keputusan_akhir',
        'sumber_keputusan',
        'alasan_keputusan',
        'diputuskan_pada',
        'diterapkan_pada',
        'pesan_error',
    ];

    protected function casts(): array
    {
        return [
            'id_pemeriksaan' => 'integer',
            'id_laporan' => 'integer',
            'pemeriksaan_ke' => 'integer',
            'confidence_ai' => 'float',
            'usulan_revisi' => 'array',
            'diputuskan_pada' => 'datetime',
            'diterapkan_pada' => 'datetime',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanSoal::class, 'id_laporan', 'id_laporan');
    }

    public function perubahan(): HasMany
    {
        return $this->hasMany(RiwayatPerubahanSoal::class, 'id_pemeriksaan', 'id_pemeriksaan');
    }
}

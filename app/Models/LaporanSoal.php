<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanSoal extends Model
{
    protected $table = 'laporan_soal';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'nrp_pelapor',
        'id_soal_percobaan',
        'kategori',
        'alasan_laporan',
        'status_laporan',
        'waktu_selesai',
    ];

    protected function casts(): array
    {
        return [
            'id_laporan' => 'integer',
            'id_soal_percobaan' => 'integer',
            'waktu_selesai' => 'datetime',
        ];
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'nrp_pelapor', 'nrp');
    }

    public function soalPercobaan(): BelongsTo
    {
        return $this->belongsTo(SoalPercobaan::class, 'id_soal_percobaan', 'id_soal_percobaan');
    }

    public function pemeriksaan(): HasMany
    {
        return $this->hasMany(PemeriksaanLaporanSoal::class, 'id_laporan', 'id_laporan');
    }
}

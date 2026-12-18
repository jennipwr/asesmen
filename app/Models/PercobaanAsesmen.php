<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PercobaanAsesmen extends Model
{
    protected $table = 'percobaan_asesmen';

    protected $primaryKey = 'id_percobaan';

    protected $fillable = [
        'id_pertemuan',
        'nrp_mahasiswa',
        'id_percobaan_sumber',
        'percobaan_ke',
        'tipe_percobaan',
        'waktu_mulai',
        'waktu_selesai',
        'status_percobaan',
        'status_hasil',
        'jumlah_benar',
        'jumlah_salah',
        'jumlah_soal_dibatalkan',
        'nilai_akhir',
        'batas_penguasaan_snapshot',
        'versi_hasil',
        'ringkasan_hasil',
    ];

    protected function casts(): array
    {
        return [
            'id_percobaan' => 'integer',
            'id_pertemuan' => 'integer',
            'id_percobaan_sumber' => 'integer',
            'percobaan_ke' => 'integer',
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'jumlah_benar' => 'integer',
            'jumlah_salah' => 'integer',
            'jumlah_soal_dibatalkan' => 'integer',
            'nilai_akhir' => 'float',
            'batas_penguasaan_snapshot' => 'float',
            'versi_hasil' => 'integer',
        ];
    }

    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(Pertemuan::class, 'id_pertemuan', 'id_pertemuan');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'nrp_mahasiswa', 'nrp');
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(PercobaanAsesmen::class, 'id_percobaan_sumber', 'id_percobaan');
    }

    public function soalPercobaan(): HasMany
    {
        return $this->hasMany(SoalPercobaan::class, 'id_percobaan', 'id_percobaan');
    }

    public function hasilTopik(): HasMany
    {
        return $this->hasMany(HasilTopikPercobaan::class, 'id_percobaan', 'id_percobaan');
    }

    public function rekomendasi(): HasMany
    {
        return $this->hasMany(RekomendasiBelajar::class, 'id_percobaan', 'id_percobaan');
    }

    public function scopeFilterJenis(Builder $query, string $jenis): Builder
    {
        if ($jenis === 'semua') {
            return $query;
        }

        return $query->where(function ($filterJenis) use ($jenis) {
            $filterJenis->where('tipe_percobaan', $jenis);

            // Riwayat versi lama masih memakai tipe "adaptif".
            if (in_array($jenis, ['remedial', 'penguatan'], true)) {
                $sumberRemedial = DB::table('percobaan_asesmen as sumber')
                    ->join(
                        'hasil_topik_percobaan as hasil',
                        'hasil.id_percobaan',
                        '=',
                        'sumber.id_percobaan'
                    )
                    ->where(function ($nilai) {
                        $nilai->whereNull('hasil.persentase')
                            ->orWhereColumn(
                                'hasil.persentase',
                                '<',
                                'sumber.batas_penguasaan_snapshot'
                            );
                    })
                    ->select('sumber.id_percobaan');

                $filterJenis->orWhere(function ($lama) use ($jenis, $sumberRemedial) {
                    $lama->where('tipe_percobaan', 'adaptif')
                        ->whereHas('sumber.hasilTopik');

                    if ($jenis === 'remedial') {
                        $lama->whereIn('id_percobaan_sumber', $sumberRemedial);
                    } else {
                        $lama->whereNotIn('id_percobaan_sumber', $sumberRemedial);
                    }
                });
            }
        });
    }
}

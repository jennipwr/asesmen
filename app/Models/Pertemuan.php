<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pertemuan extends Model
{
    protected $table = 'pertemuan';

    protected $primaryKey = 'id_pertemuan';

    protected $fillable = [
        'nomor_pertemuan',
        'judul_pertemuan',
        'batas_penguasaan',
        'status_pertemuan',
        'jumlah_soal_awal',
        'jumlah_soal_ulang',
        'kunci_pertemuan_berikutnya',
        'tampilkan_tinjauan_jawaban',
    ];

    protected function casts(): array
    {
        return [
            'id_pertemuan' => 'integer',
            'nomor_pertemuan' => 'integer',
            'batas_penguasaan' => 'float',
            'jumlah_soal_awal' => 'integer',
            'jumlah_soal_ulang' => 'integer',
            'kunci_pertemuan_berikutnya' => 'boolean',
            'tampilkan_tinjauan_jawaban' => 'boolean',
        ];
    }

    public function materi(): HasMany
    {
        return $this->hasMany(Materi::class, 'id_pertemuan', 'id_pertemuan');
    }

    public function percobaan(): HasMany
    {
        return $this->hasMany(PercobaanAsesmen::class, 'id_pertemuan', 'id_pertemuan');
    }
}

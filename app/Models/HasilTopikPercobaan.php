<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilTopikPercobaan extends Model
{
    protected $table = 'hasil_topik_percobaan';

    protected $primaryKey = 'id_hasil_topik';

    protected $fillable = [
        'id_percobaan',
        'id_topik',
        'jumlah_soal',
        'jumlah_benar',
        'jumlah_salah',
        'persentase',
        'penjelasan_hasil',
        'skor_kelemahan',
        'alasan_rekomendasi',
    ];

    protected function casts(): array
    {
        return [
            'id_hasil_topik' => 'integer',
            'id_percobaan' => 'integer',
            'id_topik' => 'integer',
            'jumlah_soal' => 'integer',
            'jumlah_benar' => 'integer',
            'jumlah_salah' => 'integer',
            'persentase' => 'float',
            'skor_kelemahan' => 'float',

        ];
    }

    public function percobaan(): BelongsTo
    {
        return $this->belongsTo(PercobaanAsesmen::class, 'id_percobaan', 'id_percobaan');
    }

    public function topik(): BelongsTo
    {
        return $this->belongsTo(TopikMateri::class, 'id_topik', 'id_topik');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekomendasiBelajar extends Model
{
    protected $table = 'rekomendasi_belajar';

    protected $primaryKey = 'id_rekomendasi_belajar';

    protected $fillable = [
        'id_percobaan',
        'id_chunk',
        'alasan_rekomendasi',
    ];

    protected function casts(): array
    {
        return [
            'id_rekomendasi_belajar' => 'integer',
            'id_percobaan' => 'integer',
            'id_chunk' => 'integer',
        ];
    }

    public function percobaan(): BelongsTo
    {
        return $this->belongsTo(PercobaanAsesmen::class, 'id_percobaan', 'id_percobaan');
    }

    public function chunk(): BelongsTo
    {
        return $this->belongsTo(ChunkMateri::class, 'id_chunk', 'id_chunk');
    }
}

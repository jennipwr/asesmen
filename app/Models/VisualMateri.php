<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisualMateri extends Model
{
    protected $table = 'visual_materi';

    protected $primaryKey = 'id_visual';

    protected $fillable = [
        'id_materi',
        'id_chunk',
        'nomor_lokasi',
        'jenis_visual',
        'path_visual',
        'teks_ocr',
        'deskripsi_visual',
        'status_analisis',
    ];

    protected function casts(): array
    {
        return [
            'id_visual' => 'integer',
            'id_materi' => 'integer',
            'id_chunk' => 'integer',
            'nomor_lokasi' => 'integer',
        ];
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'id_materi', 'id_materi');
    }

    public function chunk(): BelongsTo
    {
        return $this->belongsTo(ChunkMateri::class, 'id_chunk', 'id_chunk');
    }
}

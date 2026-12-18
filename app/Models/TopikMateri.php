<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TopikMateri extends Model
{
    protected $table = 'topik_materi';

    protected $primaryKey = 'id_topik';

    protected $fillable = [
        'id_materi',
        'nama_topik',
        'deskripsi_topik',
        'subtopik_json',
        'konsep_json',
        'urutan_topik',
        'kuota_soal_awal',
    ];

    protected function casts(): array
    {
        return [
            'id_topik' => 'integer',
            'id_materi' => 'integer',
            'subtopik_json' => 'array',
            'konsep_json' => 'array',
            'urutan_topik' => 'integer',
            'kuota_soal_awal' => 'integer',
        ];
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'id_materi', 'id_materi');
    }

    public function chunks(): HasMany
    {
        return $this->hasMany(ChunkMateri::class, 'id_topik', 'id_topik');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'id_topik', 'id_topik');
    }
}

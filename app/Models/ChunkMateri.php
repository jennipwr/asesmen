<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChunkMateri extends Model
{
    protected $table = 'chunk_materi';

    protected $primaryKey = 'id_chunk';

    protected $fillable = [
        'ref_chunk_nlp',
        'halaman_json',
        'id_topik',
        'nomor_chunk',
        'halaman_mulai',
        'halaman_selesai',
        'isi_teks',
        'judul_bagian',
        'jenis_lokasi',
        'hash_chunk',
        'status_chunk',
    ];

    protected function casts(): array
    {
        return [
            'halaman_json' => 'array',
            'id_chunk' => 'integer',
            'id_topik' => 'integer',
            'nomor_chunk' => 'integer',
            'halaman_mulai' => 'integer',
            'halaman_selesai' => 'integer',
        ];
    }

    public function topik(): BelongsTo
    {
        return $this->belongsTo(TopikMateri::class, 'id_topik', 'id_topik');
    }

}

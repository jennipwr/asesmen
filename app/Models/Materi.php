<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Materi extends Model
{
    protected $table = 'materi';

    protected $primaryKey = 'id_materi';

    protected $fillable = [
        'nlp_job_id',
        'nlp_request_id',
        'nlp_material_id',
        'source_sha256',
        'nlp_registry_version',
        'id_pertemuan',
        'judul_materi',
        'deskripsi',
        'nama_file_asli',
        'path_file',
        'tipe_file',
        'status_pemrosesan',
        'pesan_error',
        'status_materi',
    ];

    protected function casts(): array
    {
        return [
            'id_materi' => 'integer',
            'id_pertemuan' => 'integer',
        ];
    }

    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(Pertemuan::class, 'id_pertemuan', 'id_pertemuan');
    }

    public function topik(): HasMany
    {
        return $this->hasMany(TopikMateri::class, 'id_materi', 'id_materi');
    }

    public function generasiBank(): HasOne
    {
        return $this->hasOne(GenerasiBankMateri::class, 'id_materi');
    }

}

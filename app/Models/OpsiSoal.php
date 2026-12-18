<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpsiSoal extends Model
{
    protected $table = 'opsi_soal';

    protected $primaryKey = 'id_opsi';

    protected $fillable = [
        'id_soal',
        'label_opsi',
        'isi_opsi',
        'path_gambar',
        'is_benar',
        'tag_miskonsepsi',
        'alasan_opsi',
    ];

    protected function casts(): array
    {
        return [
            'id_opsi' => 'integer',
            'id_soal' => 'integer',
            'is_benar' => 'boolean',
        ];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'id_soal', 'id_soal');
    }
}

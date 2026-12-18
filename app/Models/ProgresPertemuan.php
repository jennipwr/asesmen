<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgresPertemuan extends Model
{
    protected $table = 'progres_pertemuan';

    protected $primaryKey = 'id_progres';

    protected $fillable = [
        'nrp_mahasiswa',
        'id_pertemuan',
        'id_percobaan_sumber',
        'akses_dibuka_pada',
        'status_penguasaan',
        'perlu_remedial',
    ];

    protected function casts(): array
    {
        return [
            'id_progres' => 'integer',
            'id_pertemuan' => 'integer',
            'id_percobaan_sumber' => 'integer',
            'akses_dibuka_pada' => 'datetime',
            'perlu_remedial' => 'boolean',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'nrp_mahasiswa', 'nrp');
    }

    public function pertemuan(): BelongsTo
    {
        return $this->belongsTo(Pertemuan::class, 'id_pertemuan', 'id_pertemuan');
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(PercobaanAsesmen::class, 'id_percobaan_sumber', 'id_percobaan');
    }
}

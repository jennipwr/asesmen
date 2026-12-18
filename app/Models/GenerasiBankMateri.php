<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GenerasiBankMateri extends Model
{
    protected $table = 'generasi_bank_materi';

    protected $fillable = [
        'id_materi',
        'status',
        'minimum_per_topik',
        'kuota_per_topik',
        'kkm',
        'mulai_pada',
        'jadwal_pada',
        'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'minimum_per_topik' => 'integer',
            'kuota_per_topik' => 'integer',
            'kkm' => 'integer',
            'mulai_pada' => 'datetime',
            'jadwal_pada' => 'datetime',
            'selesai_pada' => 'datetime',
        ];
    }

    public function materi(): BelongsTo
    {
        return $this->belongsTo(Materi::class, 'id_materi');
    }

    public function persentase(): int
    {
        if ($this->status === 'berhasil') {
            return 100;
        }
        if ($this->status === 'gagal') {
            return 0;
        }

        $durasi = max(1, $this->jadwal_pada->timestamp - $this->mulai_pada->timestamp);
        $waktu = now()->timestamp - $this->mulai_pada->timestamp;

        return max(0, min(99, (int) floor(100 * $waktu / $durasi)));
    }
}

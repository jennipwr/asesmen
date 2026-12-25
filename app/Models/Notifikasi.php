<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_user',
        'id_laporan',
        'pesan',
        'kunci_peristiwa',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'id_notifikasi' => 'integer',
            'id_user' => 'integer',
            'id_laporan' => 'integer',
            'dibaca_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(LaporanSoal::class, 'id_laporan', 'id_laporan');
    }
}

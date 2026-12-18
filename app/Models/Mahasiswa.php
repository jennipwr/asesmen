<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';

    protected $primaryKey = 'nrp';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'nrp',
        'id_user',
        'angkatan',
        'program_studi',
    ];

    protected function casts(): array
    {
        return [
            'id_user' => 'integer',
            'angkatan' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function percobaan(): HasMany
    {
        return $this->hasMany(PercobaanAsesmen::class, 'nrp_mahasiswa', 'nrp');
    }

    public function progres(): HasMany
    {
        return $this->hasMany(ProgresPertemuan::class, 'nrp_mahasiswa', 'nrp');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanPembelajaran extends Model
{
    protected $table = 'pengaturan_pembelajaran';

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = ['id', 'kunci_pertemuan_berikutnya'];

    protected $casts = ['kunci_pertemuan_berikutnya' => 'boolean'];

    public static function kunciAktif(): bool
    {
        return static::find(1)?->kunci_pertemuan_berikutnya ?? true;
    }
}

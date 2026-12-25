<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Soal extends Model
{
    protected $table = 'soal';

    protected $primaryKey = 'id_soal';

    protected $fillable = [
        'id_topik',
        'id_chunk',
        'pertanyaan',
        'sumber_soal',
        'penjelasan_jawaban',
        'status_validasi',
        'is_aktif',
        'versi',
        'subtopik',
        'konsep_target',
        'level_kognitif',
        'kutipan_sumber',
        'fingerprint_soal',
        'tipe_soal',
        'rubrik_json',
        'jawaban_acuan',
        'alternatif_jawaban',
        'ref_soal_nlp',
        'nlp_generation_job_id',
        'metadata_nlp_json',
    ];

    protected function casts(): array
    {
        return [
            'id_soal' => 'integer',
            'id_topik' => 'integer',
            'id_chunk' => 'integer',
            'is_aktif' => 'boolean',
            'versi' => 'integer',
            'rubrik_json' => 'array',
            'metadata_nlp_json' => 'array',
        ];
    }

    public function topik(): BelongsTo
    {
        return $this->belongsTo(TopikMateri::class, 'id_topik', 'id_topik');
    }

    public function chunk(): BelongsTo
    {
        return $this->belongsTo(ChunkMateri::class, 'id_chunk', 'id_chunk');
    }

    public function opsi(): HasMany
    {
        return $this->hasMany(OpsiSoal::class, 'id_soal', 'id_soal');
    }

    public function pemakaian(): HasMany
    {
        return $this->hasMany(SoalPercobaan::class, 'id_soal', 'id_soal');
    }

    public function riwayatPerubahan(): HasMany
    {
        return $this->hasMany(RiwayatPerubahanSoal::class, 'id_soal', 'id_soal');
    }

    public static function fingerprint(string $teks): string
    {
        return hash('sha256', mb_strtolower(trim(preg_replace('/\s+/u', ' ', $teks))));
    }

    public static function fingerprintAda(string $teks, ?int $kecuali = null): bool
    {
        $fp = self::fingerprint($teks);
        $bank = self::query()->when($kecuali !== null, fn ($q) => $q->where('id_soal', '!=', $kecuali));

        return (clone $bank)->where('fingerprint_soal', $fp)->exists()
            || $bank->whereNull('fingerprint_soal')->select('id_soal', 'pertanyaan')->lazyById(200, 'id_soal')
                ->contains(fn ($s) => self::fingerprint($s->pertanyaan) === $fp);
    }

    public function scopeTersedia($query)
    {
        return $query->where('is_aktif', true)
            ->where('status_validasi', 'valid')
            ->whereNotExists(self::laporanAktifQuery());
    }

    public static function laporanAktifQuery()
    {
        return \Illuminate\Support\Facades\DB::table('laporan_soal')
            ->join('soal_percobaan', 'soal_percobaan.id_soal_percobaan', '=', 'laporan_soal.id_soal_percobaan')
            ->whereColumn('soal_percobaan.id_soal', 'soal.id_soal')
            ->whereColumn('soal_percobaan.versi_soal_snapshot', 'soal.versi')
            ->where('laporan_soal.status_laporan', '!=', 'selesai');
    }

    public function scopeKarantina($query)
    {
        return $query->where('is_aktif', true)->whereExists(self::laporanAktifQuery());
    }

    public function laporanAktif()
    {
        return LaporanSoal::where('status_laporan', '!=', 'selesai')
            ->whereHas('soalPercobaan', fn ($query) => $query
                ->where('id_soal', $this->getKey())
                ->where('versi_soal_snapshot', $this->versi));
    }

    public function getDikarantinaAttribute(): bool
    {
        return $this->is_aktif && $this->laporanAktif()->exists();
    }
}

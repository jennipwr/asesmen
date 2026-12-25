<?php

namespace App\Services;

use App\Models\Materi;
use App\Models\Pertemuan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SimpanBlueprintNlp
{
    public function __construct(private BlueprintBloomNlp $bloom) {}

    public function simpan(int $id, ?int $jumlah = null, ?array $manual = null): array
    {
        return DB::transaction(function () use ($id, $jumlah, $manual) {
            $awal = Materi::findOrFail($id);
            $p = Pertemuan::query()->lockForUpdate()->findOrFail($awal->id_pertemuan);
            $m = Materi::query()->lockForUpdate()->findOrFail($id);
            if ($m->id_pertemuan !== $p->getKey() || $p->status_pertemuan !== 'draft' || $m->status_materi !== 'draft' || $m->status_pemrosesan !== 'berhasil' || !$m->nlp_registry_version || $p->materi()->count() !== 1 || $p->percobaan()->exists() || $m->generasiBank()->exists() || DB::table('job_bank_nlp')->where('id_materi', $id)->exists()) {
                throw new RuntimeException('Blueprint hanya dapat diatur pada pertemuan draft dengan satu materi NLP selesai, sebelum generasi dan asesmen.');
            }
            $topik = $m->topik()->orderBy('urutan_topik')->lockForUpdate()->get();
            $minimum = $this->bloom->jumlahMinimum($topik->count());
            $tersimpan = $topik->pluck('kuota_soal_awal')->unique();
            $jumlah = $jumlah ?? ($tersimpan->count() === 1 && $tersimpan->first() >= $minimum && $tersimpan->first() <= 8 ? $tersimpan->first() : $minimum);
            if ($jumlah < $minimum || $jumlah > 8) throw new RuntimeException('Jumlah soal per topik di luar batas.');
            if ($manual !== null && (count($manual) !== $topik->count() || array_diff($topik->modelKeys(), array_keys($manual)))) throw new RuntimeException('Distribusi manual harus mencakup seluruh topik.');
            $hasil = [];
            foreach ($topik as $t) {
                if (!$t->ref_topik_nlp || !is_array($t->kelayakan_bloom_json) || $t->soal()->exists()) throw new RuntimeException('Topik belum siap atau sudah memiliki bank soal.');
                $kapasitas = $t->kelayakan_bloom_json;
                $lama = $t->blueprint_bloom_json;
                $kuota = $manual !== null ? $manual[$t->getKey()] : (is_array($lama) && $this->bloom->validasi($lama, $kapasitas, $jumlah) ? $lama : $this->bloom->rekomendasi($kapasitas, $jumlah));
                if (!is_array($kuota) || !$this->bloom->validasi($kuota, $kapasitas, $jumlah)) throw new RuntimeException('Blueprint tidak valid: '.$t->nama_topik);
                $t->update(['blueprint_bloom_json' => $kuota, 'kuota_soal_awal' => $jumlah]);
                $hasil[] = ['id_topik' => $t->getKey(), 'nama_topik' => $t->nama_topik, 'blueprint' => $kuota];
            }
            $p->update(['jumlah_soal_awal' => $jumlah * $topik->count()]);
            return $hasil;
        });
    }
}

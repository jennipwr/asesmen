<?php

namespace App\Services;

use App\Models\Materi;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StokBankNlp
{
    public function hitung(array $blueprint, array $kapasitas, array $stok, int $faktor): array
    {
        if (! in_array($faktor, [1, 2], true)) {
            throw new RuntimeException('Faktor stok harus 1 atau 2.');
        }

        $hasil = [];

        foreach ($blueprint as $cell => $jumlah) {
            $batas = $kapasitas[$cell] ?? 0;

            if ($jumlah < 0 || $jumlah > $batas) {
                throw new RuntimeException('Blueprint melebihi kapasitas: ' . $cell);
            }

            $target = min($jumlah * $faktor, $batas);
            $tersedia = $stok[$cell] ?? 0;

            $hasil[$cell] = [
                'minimum' => $jumlah,
                'target' => $target,
                'tersedia' => $tersedia,
                'kurang' => max(0, $target - $tersedia),
            ];
        }

        return $hasil;
    }

    public function pastikanSiap(Materi $materi): void
    {
        if (! $materi->nlp_job_id
            || ! $materi->nlp_registry_version
            || $materi->status_pemrosesan !== 'berhasil'
            || ! in_array($materi->status_materi, ['draft', 'published'], true)) {
            throw new RuntimeException('Materi NLP belum siap atau tidak aktif.');
        }
    }

    public function materi(Materi $materi, int $faktor, bool $untukGenerasi = false): array
    {
        $this->pastikanSiap($materi);
        $blueprint = [];
        $kapasitas = [];
        $stok = [];
        $cadanganKarantina = [];

        $topik = $materi->topik()
            ->with(['soal' => fn ($query) => $query->where('is_aktif', true)->where('status_validasi', 'valid')->with('opsi')])
            ->get();

        $bloom = new BlueprintBloomNlp();
        $minimum = $bloom->jumlahMinimum($topik->count());

        foreach ($topik as $item) {
            if (! $item->ref_topik_nlp || $item->kuota_soal_awal < $minimum
                || ! $bloom->validasi(
                    $item->blueprint_bloom_json ?? [],
                    $item->kelayakan_bloom_json ?? [],
                    $item->kuota_soal_awal
                )) {
                throw new RuntimeException('Blueprint belum valid: ' . $item->nama_topik);
            }

            $soalLayak = $item->soal->filter(fn ($soal) => ValidasiSoalBank::layak($soal, true));
            $stokBloom = $soalLayak->reject(fn ($soal) => $soal->dikarantina)->countBy('level_kognitif');
            $stokKarantina = $soalLayak->filter(fn ($soal) => $soal->dikarantina)->countBy('level_kognitif');

            foreach ($item->blueprint_bloom_json as $level => $jumlah) {
                $cell = $item->ref_topik_nlp . '|' . $level;
                $blueprint[$cell] = $jumlah;
                $kapasitas[$cell] = $item->kelayakan_bloom_json[$level];
                $stok[$cell] = $stokBloom->get($level, 0);
                $cadanganKarantina[$cell] = $stokKarantina->get($level, 0);
            }
        }

        if (array_sum($blueprint) !== (int) $materi->pertemuan->jumlah_soal_awal) {
            throw new RuntimeException('Total blueprint tidak sesuai pertemuan.');
        }

        $hasil = $this->hitung($blueprint, $kapasitas, $stok, $faktor);

        if ($untukGenerasi) {
            foreach ($hasil as $cell => &$baris) {
                $baris['kurang'] = max(
                    0,
                    $baris['minimum'] - $baris['tersedia'],
                    $baris['target'] - $baris['tersedia'] - $cadanganKarantina[$cell]
                );
            }
            unset($baris);
        }

        // Kebutuhan paket aktual dapat melebihi target cadangan 2x.
        $permintaan = DB::table('kebutuhan_stok_latihan')
            ->whereIn('id_topik', $topik->modelKeys())->get();

        foreach ($permintaan as $item) {
            $ref = $topik->firstWhere('id_topik', $item->id_topik)->ref_topik_nlp;
            $cell = $ref . '|' . $item->level;

            if (! isset($hasil[$cell]) || ($kapasitas[$cell] ?? 0) === 0) {
                continue;
            }

            // Permintaan lama mungkin melebihi kapasitas sebelum batas rencana diperbaiki.
            $target = min((int) $item->target, $kapasitas[$cell]);
            $hasil[$cell]['target'] = max($hasil[$cell]['target'], $target);
            $hasil[$cell]['kurang'] = max($hasil[$cell]['kurang'], $target - $hasil[$cell]['tersedia']);
        }

        return $hasil;
    }

    public function selesaikanKebutuhan(Materi $materi, array $hasil): void
    {
        $topik = $materi->topik()->get()->keyBy('id_topik');
        $permintaan = DB::table('kebutuhan_stok_latihan')
            ->whereIn('id_topik', $topik->keys())->get();

        foreach ($permintaan as $item) {
            $dataTopik = $topik->get($item->id_topik);
            $cell = $dataTopik->ref_topik_nlp . '|' . $item->level;
            $kapasitas = $dataTopik->kelayakan_bloom_json[$item->level] ?? 0;

            if (! isset($hasil[$cell]) || $kapasitas <= 0) {
                continue;
            }

            $target = min((int) $item->target, $kapasitas);
            $query = DB::table('kebutuhan_stok_latihan')
                ->where('id_topik', $item->id_topik)
                ->where('level', $item->level)
                ->where('target', $item->target);

            // Cocokkan target lama agar permintaan baru tidak tertimpa.
            if ($hasil[$cell]['tersedia'] >= $target) {
                $query->delete();
            } elseif ($target < (int) $item->target) {
                $query->update(['target' => $target, 'updated_at' => now()]);
            }
        }
    }
}

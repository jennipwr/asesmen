<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\PercobaanAsesmen;
use App\Models\Pertemuan;
use App\Models\SoalPercobaan;
use App\Models\TopikMateri;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class MulaiLatihanService
{
    public function __construct(
        private DistribusiSoal $distribusi,
        private AksesPertemuanService $akses,
        private DistribusiBloom $bloom
    ) {
    }

    public function buatAtauLanjutkan(
        Mahasiswa $mahasiswa,
        Pertemuan $pertemuan
    ): PercobaanAsesmen {
        $percobaan = DB::transaction(function () use ($mahasiswa, $pertemuan) {
            Mahasiswa::whereKey($mahasiswa->nrp)
                ->lockForUpdate()
                ->firstOrFail();
            $pertemuan = Pertemuan::whereKey($pertemuan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($this->akses->bolehAkses($mahasiswa, $pertemuan), 403);

            $riwayat = $mahasiswa->percobaan()
                ->where('id_pertemuan', $pertemuan->getKey());

            $aktif = (clone $riwayat)
                ->where('status_percobaan', 'dikerjakan')
                ->first();

            if ($aktif) {
                return $aktif;
            }

            $sumber = (clone $riwayat)
                ->where('status_percobaan', 'selesai')
                ->latest('percobaan_ke')
                ->first();

            $topik = $this->topikLatihan($pertemuan);

            $blueprint = [];
            $alokasiBloom = [];
            $stokPerTopik = [];

            // Stok yang dihitung dan dipilih harus merupakan kumpulan yang sama.
            foreach ($topik as $item) {
                $idTopik = $item->getKey();
                $blueprint[$idTopik] = (int) $item->kuota_soal_awal;
                $alokasiBloom[$idTopik] = $item->blueprint_bloom_json;
                $stokPerTopik[$idTopik] = $this->ambilStokSoal($item);

                if ($alokasiBloom[$idTopik] !== null
                    && ! $this->bloom->validasi($alokasiBloom[$idTopik], $blueprint[$idTopik])) {
                    throw ValidationException::withMessages([
                        'latihan' => "Blueprint Bloom topik {$item->nama_topik} tidak valid. Hubungi admin.",
                    ]);
                }
            }

            $kuota = $blueprint;
            $kkm = $pertemuan->batas_penguasaan;
            $terpakai = collect();
            $konsepLemah = [];
            $jenis = 'awal';
            $baselineBaru = false;

            if ($sumber) {
                $rencana = $this->rencanaUlang(
                    $sumber,
                    $topik,
                    $blueprint,
                    $alokasiBloom,
                    $stokPerTopik
                );

                $jenis = $rencana['jenis'];
                $baselineBaru = $rencana['baseline_baru'];
                $kuota = $rencana['kuota'];
                $alokasiBloom = $rencana['alokasi_bloom'];
                $konsepLemah = $rencana['konsep_lemah'];
                $kkm = $sumber->batas_penguasaan_snapshot;

                $terpakai = SoalPercobaan::whereHas(
                    'percobaan',
                    function ($query) use ($mahasiswa, $pertemuan) {
                        $query->where('nrp_mahasiswa', $mahasiswa->nrp)
                            ->where('id_pertemuan', $pertemuan->getKey());
                    }
                )
                    ->pluck('id_soal')
                    ->flip();
            }

            // Simpan kebutuhan aktual sebelum membuat percobaan.
            $kekurangan = $this->catatKebutuhan($topik, $alokasiBloom, $stokPerTopik);

            if ($kekurangan) {
                return null;
            }

            $soal = $this->pilihSoalBank(
                $topik,
                $kuota,
                $alokasiBloom,
                $stokPerTopik,
                $terpakai,
                $konsepLemah
            );

            $nomorPercobaan = (int) (clone $riwayat)->max('percobaan_ke') + 1;

            $percobaan = $riwayat->create([
                'id_pertemuan' => $pertemuan->getKey(),
                'id_percobaan_sumber' => $sumber?->getKey(),
                'percobaan_ke' => $nomorPercobaan,
                'tipe_percobaan' => $sumber ? 'adaptif' : 'awal',
                'jenis_latihan' => $jenis,
                'baseline_baru' => $baselineBaru,
                'waktu_mulai' => now(),
                'batas_penguasaan_snapshot' => $kkm,
            ]);

            $this->simpanPaketSoal($percobaan, $soal);

            return $percobaan;
        }, 3);

        // Lempar pesan setelah commit agar permintaan stok tidak ikut rollback.
        if ($percobaan === null) {
            throw ValidationException::withMessages([
                'latihan' => 'Paket soal sedang disiapkan otomatis. Silakan coba lagi nanti.',
            ]);
        }

        return $percobaan;
    }

    private function topikLatihan(Pertemuan $pertemuan): Collection
    {
        $topik = TopikMateri::whereHas('materi', function ($query) use ($pertemuan) {
            $query->where('id_pertemuan', $pertemuan->getKey())
                ->where('status_materi', 'published');
        })
            ->where('kuota_soal_awal', '>', 0)
            ->orderBy('urutan_topik')
            ->orderBy('id_topik')
            ->get();

        if ($topik->isEmpty()) {
            throw ValidationException::withMessages([
                'latihan' => 'Belum ada topik latihan yang tersedia.',
            ]);
        }

        return $topik;
    }

    private function rencanaUlang(
        PercobaanAsesmen $sumber,
        Collection $topik,
        array $blueprint,
        array $blueprintBloom,
        array $stokPerTopik
    ): array {
        if ($sumber->status_hasil !== 'final') {
            throw ValidationException::withMessages([
                'latihan' => 'Tunggu hasil latihan sebelumnya menjadi final.',
            ]);
        }

        $awal = PercobaanAsesmen::where('nrp_mahasiswa', $sumber->nrp_mahasiswa)
            ->where('id_pertemuan', $sumber->id_pertemuan)
            ->where(fn ($query) => $query->where('tipe_percobaan', 'awal')->orWhere('baseline_baru', true))
            ->where('status_percobaan', 'selesai')
            ->latest('percobaan_ke')
            ->firstOrFail();

        $soalAwal = $awal->soalPercobaan()->get()->groupBy('id_topik');

        // Gunakan snapshot awal selama seluruh topik lama masih tersedia.
        // Jika daftar topik berubah, pakai blueprint terbaru tanpa redistribusi
        // hasil belajar pada paket transisi; topik baru belum pernah diuji.
        $topikBerubah = array_diff(array_keys($blueprint), $soalAwal->keys()->all())
            || array_diff($soalAwal->keys()->all(), array_keys($blueprint));

        if (! $topikBerubah) {
            foreach ($topik as $item) {
                $idTopik = $item->getKey();
                $soalTopik = $soalAwal->get($idTopik);
                $jumlahAwal = $soalTopik->count();

                if ($blueprintBloom[$idTopik] !== null) {
                    $komposisiAwal = array_fill_keys(['C1', 'C2', 'C3', 'C4', 'C5', 'C6'], 0);

                    foreach ($soalTopik as $soal) {
                        $level = $soal->metadata_soal_snapshot['level_kognitif'] ?? null;

                        if (! isset($komposisiAwal[$level])) {
                            $topikBerubah = true;
                            break 2;
                        }

                        $komposisiAwal[$level]++;
                    }

                    $kapasitas = $item->kelayakan_bloom_json ?? [];

                    foreach ($komposisiAwal as $level => $jumlah) {
                        if ($jumlah > 0 && $kapasitas && ($kapasitas[$level] ?? 0) < $jumlah) {
                            $topikBerubah = true;
                            break 2;
                        }
                    }

                    $blueprintBloom[$idTopik] = $komposisiAwal;
                }

                $blueprint[$idTopik] = $jumlahAwal;
            }
        }

        if ($topikBerubah) {
            // Hindari campuran blueprint lama dan baru jika pemeriksaan di atas berhenti.
            foreach ($topik as $item) {
                $blueprint[$item->getKey()] = (int) $item->kuota_soal_awal;
                $blueprintBloom[$item->getKey()] = $item->blueprint_bloom_json;
            }
        }

        $kkm = (float) $sumber->batas_penguasaan_snapshot;
        $profil = [];
        $soalTerakhir = $sumber->soalPercobaan()->with('jawaban')->get()->groupBy('id_topik');

        foreach ($blueprint as $idTopik => $jumlah) {
            $profil[$idTopik] = $this->ringkasan($soalTerakhir->get($idTopik, collect()));
        }

        $jenis = $this->distribusi->jenisLatihan($blueprint, $profil, $kkm);

        if ($topikBerubah) {
            // Klasifikasi berdasarkan topik yang benar-benar sudah diuji.
            $profilLama = $soalTerakhir->map(fn ($items) => $this->ringkasan($items))->all();
            $jenis = $this->distribusi->jenisLatihan($soalTerakhir->map->count()->all(), $profilLama, $kkm);
        }

        if ($jenis === 'mandiri' || $topikBerubah) {
            return [
                'kuota' => $blueprint,
                'alokasi_bloom' => $blueprintBloom,
                'konsep_lemah' => [],
                'jenis' => $jenis,
                'baseline_baru' => $topikBerubah,
            ];
        }

        // Tentukan rumus di tingkat Bloom menurut mastery topiknya sendiri.
        $jenisPerTopik = [];
        foreach ($profil as $idTopik => $hasil) {
            $jenisPerTopik[$idTopik] = $hasil['mastery'] === null || $hasil['mastery'] < $kkm
                ? 'remedial'
                : 'penguatan';
        }

        $riwayatBloom = $this->profilBloomTerakhir($sumber, $blueprintBloom, $jenisPerTopik);
        $pilihanKuota = [];
        $minimum = [];
        $maksimum = [];

        foreach ($topik as $item) {
            $idTopik = $item->getKey();
            $jumlah = $blueprint[$idTopik];
            $stok = $stokPerTopik[$idTopik];

            // Batas penerima dari STA, dan maksimal satu kuota dari setiap donor lain.
            $batasTambahan = $jenis === 'remedial'
                ? $profil[$idTopik]['jumlah_salah']
                : $profil[$idTopik]['jumlah_bermasalah_total'];

            $batasTambahan = min($batasTambahan, count($blueprint) - 1);

            if ($blueprintBloom[$idTopik] === null) {
                // Kompatibilitas untuk bank lama tanpa blueprint Bloom.
                $minimum[$idTopik] = $stok->where('tipe_soal', 'uraian')->isNotEmpty()
                    && $stok->where('tipe_soal', 'pilihan_ganda')->isNotEmpty()
                    ? 2
                    : 1;

                $maksimum[$idTopik] = $stok->where('tipe_soal', 'pilihan_ganda')->count()
                    + min(1, $stok->where('tipe_soal', 'uraian')->count());

                continue;
            }

            // Rencana dibatasi kapasitas kandidat NLP, bukan stok fisik saat ini.
            try {
                $stokBloom = $this->bloom->batasRencana(
                    $blueprintBloom[$idTopik],
                    $item->kelayakan_bloom_json,
                    $jumlah + $batasTambahan
                );
                $pilihan = $this->bloom->pilihanKuota(
                    $blueprintBloom[$idTopik],
                    $riwayatBloom['profil'][$idTopik] ?? [],
                    $stokBloom,
                    $jenisPerTopik[$idTopik],
                    $batasTambahan
                );
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages([
                    'latihan' => $item->nama_topik . ': ' . $e->getMessage(),
                ]);
            }

            $pilihanKuota[$idTopik] = $pilihan;
            $minimum[$idTopik] = min(array_keys($pilihan));
            $maksimum[$idTopik] = max(array_keys($pilihan));
        }

        // Distribusi STA antartopik hanya menggunakan slot yang benar-benar layak.
        $rencana = $this->distribusi->rencana($blueprint, $profil, $kkm, $minimum, $maksimum);
        $alokasiBloom = [];

        foreach ($rencana['kuota'] as $idTopik => $jumlah) {
            $alokasiBloom[$idTopik] = $blueprintBloom[$idTopik] === null
                ? null
                : $pilihanKuota[$idTopik][$jumlah];
        }

        return [
            'kuota' => $rencana['kuota'],
            'alokasi_bloom' => $alokasiBloom,
            'konsep_lemah' => $riwayatBloom['konsep_lemah'],
            'jenis' => $jenis,
            'baseline_baru' => false,
        ];
    }

    // Jawaban PG dibaca dari snapshot, bukan kunci bank sekarang.
    // Uraian sudah berskala 0–1; tidak dibagi 100 untuk kedua kalinya.
    private function bacaJawaban(SoalPercobaan $soal): array
    {
        $jawaban = $soal->jawaban;

        if ($soal->tipe_soal_snapshot === 'uraian') {
            if (! $jawaban
                || $jawaban->status_penilaian !== 'final'
                || $jawaban->skor_normalisasi === null
                || $jawaban->skor_normalisasi < 0
                || $jawaban->skor_normalisasi > 1) {
                throw ValidationException::withMessages([
                    'latihan' => 'Penilaian uraian belum lengkap atau tidak valid.',
                ]);
            }

            return ['skor' => (float) $jawaban->skor_normalisasi];
        }

        if (! $jawaban
            || $jawaban->jawaban_dipilih_snapshot === null
            || $soal->jawaban_benar_snapshot === null
            || ! in_array($jawaban->tingkat_keyakinan, [1, 2, 3], true)) {
            throw ValidationException::withMessages([
                'latihan' => 'Jawaban atau keyakinan sebelumnya belum lengkap.',
            ]);
        }

        return [
            'benar' => $jawaban->jawaban_dipilih_snapshot === $soal->jawaban_benar_snapshot,
            'keyakinan' => $jawaban->tingkat_keyakinan,
        ];
    }

    private function ringkasan(Collection $soal): array
    {
        $jawabanPG = [];
        $uraian = [];

        foreach ($soal as $item) {
            $jawaban = $this->bacaJawaban($item);

            if ($item->tipe_soal_snapshot === 'uraian') {
                $uraian[] = $jawaban['skor'];
            } else {
                $jawabanPG[] = $jawaban;
            }
        }

        return $this->distribusi->ringkasanTopik($jawabanPG, $uraian);
    }

    private function profilBloomTerakhir(
        PercobaanAsesmen $sumber,
        array $blueprintBloom,
        array $jenisPerTopik
    ): array {
        $profil = [];
        $konsepLemah = [];

        // Gunakan attempt final terakhir yang benar-benar menguji tiap Bloom.
        // Riwayat ini tidak mengubah mastery atau nilai percobaan terakhir.
        $riwayat = PercobaanAsesmen::where('nrp_mahasiswa', $sumber->nrp_mahasiswa)
            ->where('id_pertemuan', $sumber->id_pertemuan)
            ->where('status_percobaan', 'selesai')
            ->where('status_hasil', 'final')
            ->where('percobaan_ke', '<=', $sumber->percobaan_ke)
            ->latest('percobaan_ke')
            ->with('soalPercobaan.jawaban')
            ->get();

        foreach ($riwayat as $percobaan) {
            $perTopik = $percobaan->soalPercobaan->groupBy('id_topik');

            foreach ($perTopik as $idTopik => $soalTopik) {
                if (! isset($blueprintBloom[$idTopik])) {
                    continue;
                }

                $perBloom = $soalTopik->groupBy(function ($soal) {
                    return $soal->metadata_soal_snapshot['level_kognitif'] ?? '';
                });

                foreach ($perBloom as $level => $soalBloom) {
                    if (($blueprintBloom[$idTopik][$level] ?? 0) === 0
                        || isset($profil[$idTopik][$level])) {
                        continue;
                    }

                    try {
                        $hasil = $this->ringkasan($soalBloom);
                    } catch (ValidationException $e) {
                        // Riwayat lama yang tidak lengkap bukan bukti penguasaan.
                        continue;
                    }

                    $profil[$idTopik][$level] = $hasil;

                    foreach ($soalBloom as $soal) {
                        $jawaban = $this->bacaJawaban($soal);

                        if ($soal->tipe_soal_snapshot === 'uraian') {
                            $butuhLatihan = $jawaban['skor'] < 1;
                        } elseif ($jenisPerTopik[$idTopik] === 'remedial') {
                            $butuhLatihan = ! $jawaban['benar'];
                        } else {
                            $butuhLatihan = $this->distribusi->skorCBM(
                                $jawaban['benar'],
                                $jawaban['keyakinan']
                            ) < 3;
                        }

                        $konsep = $soal->metadata_soal_snapshot['konsep_target'] ?? null;

                        if ($butuhLatihan && is_string($konsep) && trim($konsep) !== '') {
                            foreach ($this->pecahKonsep($konsep) as $target) {
                                $konsepLemah[$idTopik][$level][$target] = true;
                            }
                        }
                    }
                }
            }
        }

        return [
            'profil' => $profil,
            'konsep_lemah' => $konsepLemah,
        ];
    }

    private function catatKebutuhan(Collection $topik, array $alokasi, array $stok): bool
    {
        $kurang = false;

        foreach ($topik as $item) {
            $id = $item->getKey();
            $tersedia = $stok[$id]->countBy('level_kognitif');

            foreach ($tersedia as $level => $jumlahTersedia) {
                DB::table('kebutuhan_stok_latihan')
                    ->where('id_topik', $id)
                    ->where('level', $level)
                    ->where('target', '<=', $jumlahTersedia)
                    ->delete();
            }

            foreach ($alokasi[$id] ?? [] as $level => $jumlah) {
                if ($jumlah <= $tersedia->get($level, 0)) {
                    continue;
                }

                if (! $item->ref_topik_nlp) {
                    throw ValidationException::withMessages([
                        'latihan' => 'Bank soal belum terhubung ke NLP. Hubungi admin.',
                    ]);
                }

                $kunci = ['id_topik' => $id, 'level' => $level];
                DB::table('kebutuhan_stok_latihan')->insertOrIgnore($kunci + [
                    'target' => $jumlah,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('kebutuhan_stok_latihan')->where($kunci)
                    ->where('target', '<', $jumlah)
                    ->update(['target' => $jumlah, 'updated_at' => now()]);

                $kurang = true;
            }
        }

        return $kurang;
    }

    private function pecahKonsep(string $konsep): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $konsep))));
    }

    private function ambilStokSoal(TopikMateri $topik): Collection
    {
        return $topik->soal()
            ->tersedia()
            ->with('opsi')
            ->lockForUpdate()
            ->get()
            ->filter(fn ($soal) => ValidasiSoalBank::layak(
                $soal,
                $topik->blueprint_bloom_json !== null
            ));
    }

    private function pilihSoalBank(
        Collection $topik,
        array $kuota,
        array $alokasiBloom,
        array $stokPerTopik,
        Collection $terpakai,
        array $konsepLemah
    ): Collection {
        $paket = collect();

        foreach ($topik as $item) {
            $idTopik = $item->getKey();
            $jumlah = $kuota[$idTopik];
            $stok = $stokPerTopik[$idTopik];
            $alokasi = $alokasiBloom[$idTopik];

            // Acak soal, utamakan soal yang belum pernah dikerjakan.
            $pilihan = $stok->shuffle()->sortBy(function ($soal) use ($terpakai) {
                return $terpakai->has($soal->getKey()) ? 1 : 0;
            });

            if ($alokasi !== null) {
                if (! $this->bloom->validasi($alokasi, $jumlah)) {
                    throw ValidationException::withMessages([
                        'latihan' => "Alokasi Bloom topik {$item->nama_topik} tidak valid.",
                    ]);
                }

                foreach ($alokasi as $level => $n) {
                    if ($n === 0) {
                        continue;
                    }

                    $lemah = $konsepLemah[$idTopik][$level] ?? [];
                    $kandidat = $pilihan
                        ->where('level_kognitif', $level)
                        ->sortBy(function ($soal) use ($lemah, $terpakai) {
                            $konsep = $this->pecahKonsep((string) $soal->konsep_target);
                            $prioritasKonsep = array_intersect($konsep, array_keys($lemah)) ? 0 : 2;
                            $prioritasRiwayat = $terpakai->has($soal->getKey()) ? 1 : 0;

                            return $prioritasKonsep + $prioritasRiwayat;
                        })
                        ->take($n);

                    if ($kandidat->count() !== $n) {
                        throw ValidationException::withMessages([
                            'latihan' => "Stok {$level} topik {$item->nama_topik} belum cukup. Sistem memeriksa stok otomatis; coba lagi nanti.",
                        ]);
                    }

                    $paket = $paket->concat($kandidat);
                }

                continue;
            }

            // Bank lama tanpa blueprint mempertahankan alur kompatibilitas.
            $uraian = $pilihan->where('tipe_soal', 'uraian')->take(1);
            $pg = $pilihan->where('tipe_soal', 'pilihan_ganda')->take($jumlah - $uraian->count());

            if ($pg->count() + $uraian->count() !== $jumlah) {
                throw ValidationException::withMessages([
                    'latihan' => "Stok soal valid topik {$item->nama_topik} belum cukup. Sistem memeriksa stok otomatis; coba lagi nanti.",
                ]);
            }

            $paket = $paket->concat($pg)->concat($uraian);
        }

        if ($paket->count() !== array_sum($kuota)) {
            throw ValidationException::withMessages([
                'latihan' => 'Jumlah paket soal tidak sesuai dengan alokasi.',
            ]);
        }

        return $paket;
    }

    private function simpanPaketSoal(
        PercobaanAsesmen $percobaan,
        Collection $paket
    ): void {
        foreach ($paket->shuffle()->values() as $index => $soal) {
            $kunci = null;
            $opsi = [];

            foreach ($soal->opsi->shuffle()->values() as $nomor => $item) {
                $label = chr(65 + $nomor);

                if ($item->is_benar) {
                    $kunci = $label;
                }

                $opsi[] = [
                    'id_opsi' => $item->id_opsi,
                    'isi_opsi' => $item->isi_opsi,
                    'label_opsi' => $label,
                ];
            }

            $metadata = $soal->metadata_nlp_json;
            $itemNlp = $metadata['private_item'] ?? $metadata;

            $percobaan->soalPercobaan()->create([
                'id_soal' => $soal->getKey(),
                'id_topik' => $soal->id_topik,
                'nomor_urut' => $index + 1,
                'versi_soal_snapshot' => $soal->versi,
                'pertanyaan_snapshot' => $soal->pertanyaan,
                'tipe_soal_snapshot' => $soal->tipe_soal,
                'opsi_snapshot' => $soal->tipe_soal === 'uraian' ? null : $opsi,
                'jawaban_benar_snapshot' => $soal->tipe_soal === 'uraian' ? null : $kunci,
                'rubrik_snapshot' => $soal->rubrik_json,
                'jawaban_acuan_snapshot' => $soal->jawaban_acuan,
                'alternatif_jawaban_snapshot' => $soal->alternatif_jawaban,
                'penjelasan_snapshot' => $soal->penjelasan_jawaban,
                'metadata_soal_snapshot' => $soal->only([
                    'id_chunk',
                    'level_kognitif',
                    'konsep_target',
                    'subtopik',
                    'kutipan_sumber',
                ]) + ['private_item' => $itemNlp],
            ]);
        }
    }
}

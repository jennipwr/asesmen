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
        private AksesPertemuanService $akses
    ) {
    }

    public function buatAtauLanjutkan(
        Mahasiswa $mahasiswa,
        Pertemuan $pertemuan
    ): PercobaanAsesmen {
        return DB::transaction(function () use ($mahasiswa, $pertemuan) {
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
            foreach ($topik as $item) {
                $blueprint[$item->getKey()] = (int) $item->kuota_soal_awal;
            }

            $jenis = 'awal';
            $kuota = $blueprint;
            $kkm = $pertemuan->batas_penguasaan;
            $terpakai = collect();

            if ($sumber) {
                $rencana = $this->rencanaUlang($sumber, $blueprint);
                $jenis = $rencana['jenis'];
                $kuota = $rencana['kuota'];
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

            // Pemilihan soal sementara. Nanti bagian ini disambungkan ke NLP/KG.
            $soal = $this->pilihSoalBank($topik, $kuota, $terpakai);

            $nomorPercobaan = (int) (clone $riwayat)->max('percobaan_ke') + 1;

            $percobaan = $riwayat->create([
                'id_pertemuan' => $pertemuan->getKey(),
                'id_percobaan_sumber' => $sumber?->getKey(),
                'percobaan_ke' => $nomorPercobaan,
                'tipe_percobaan' => $jenis,
                'waktu_mulai' => now(),
                'batas_penguasaan_snapshot' => $kkm,
            ]);

            $this->simpanPaketSoal($percobaan, $soal);

            return $percobaan;
        }, 3);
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
        array $blueprint
    ): array {
        if ($sumber->status_hasil !== 'final') {
            throw ValidationException::withMessages([
                'latihan' => 'Tunggu hasil latihan sebelumnya menjadi final.',
            ]);
        }

        $awal = PercobaanAsesmen::where('nrp_mahasiswa', $sumber->nrp_mahasiswa)
            ->where('id_pertemuan', $sumber->id_pertemuan)
            ->where('tipe_percobaan', 'awal')
            ->where('status_percobaan', 'selesai')
            ->oldest('percobaan_ke')
            ->firstOrFail();

        // Ambil kuota awal yang benar-benar diberikan pada attempt pertama.
        $kuotaAwal = $awal->soalPercobaan()
            ->select('id_topik', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('id_topik')
            ->pluck('jumlah', 'id_topik');

        if ($kuotaAwal->count() !== count($blueprint)) {
            throw ValidationException::withMessages([
                'latihan' => 'Daftar topik telah berubah. Hubungi admin.',
            ]);
        }

        foreach ($blueprint as $idTopik => $jumlah) {
            if (! $kuotaAwal->has($idTopik)) {
                throw ValidationException::withMessages([
                    'latihan' => 'Daftar topik telah berubah. Hubungi admin.',
                ]);
            }

            $blueprint[$idTopik] = (int) $kuotaAwal->get($idTopik);
        }

        $kkm = $sumber->batas_penguasaan_snapshot;
        $profil = $this->profilTopik($sumber, $blueprint);

        try {
            $rencana = $this->distribusi->rencana($blueprint, $profil, $kkm);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'latihan' => $exception->getMessage(),
            ]);
        }

        return $rencana;
    }

    private function profilTopik(
        PercobaanAsesmen $sumber,
        array $blueprint
    ): array {
        $soalPerTopik = $sumber->soalPercobaan()
            ->with('jawaban')
            ->get()
            ->groupBy('id_topik');

        $profil = [];

        foreach ($blueprint as $idTopik => $jumlah) {
            $jawabanValid = [];
            $soalTopik = $soalPerTopik->get($idTopik, collect());

            foreach ($soalTopik as $soal) {
                if ($soal->status_penilaian === 'dibatalkan') {
                    continue;
                }

                $jawaban = $soal->jawaban;

                if (! $jawaban || $jawaban->jawaban_dipilih_snapshot === null) {
                    throw ValidationException::withMessages([
                        'latihan' => 'Data jawaban sebelumnya belum lengkap.',
                    ]);
                }

                if (! in_array($jawaban->tingkat_keyakinan, [1, 2, 3], true)) {
                    throw ValidationException::withMessages([
                        'latihan' => 'Data keyakinan sebelumnya belum lengkap.',
                    ]);
                }

                $kunci = $soal->jawaban_benar_koreksi ?? $soal->jawaban_benar_snapshot;
                $jawabanValid[] = [
                    'benar' => $jawaban->jawaban_dipilih_snapshot === $kunci,
                    'keyakinan' => $jawaban->tingkat_keyakinan,
                ];
            }

            $profil[$idTopik] = $this->distribusi->ringkasanTopik($jawabanValid);
        }

        return $profil;
    }

    private function pilihSoalBank(
        Collection $topik,
        array $kuota,
        Collection $terpakai
    ): Collection {
        $paket = collect();

        foreach ($topik as $item) {
            $idTopik = $item->getKey();
            $jumlah = $kuota[$idTopik];

            $stok = $item->soal()
                ->tersedia()
                ->with('opsi')
                ->lockForUpdate()
                ->get()
                ->filter(function ($soal) {
                    return $soal->opsi->count() >= 2
                        && $soal->opsi->count() <= 5
                        && $soal->opsi->where('is_benar', true)->count() === 1;
                });

            if ($stok->count() < $jumlah) {
                $kurang = $jumlah - $stok->count();

                throw ValidationException::withMessages([
                    'latihan' => "Topik {$item->nama_topik} kekurangan "
                        ."{$kurang} soal valid. Hubungi admin.",
                ]);
            }

            // Sementara masih acak, dengan prioritas soal yang belum dikerjakan.
            $pilihan = $stok
                ->shuffle()
                ->sortBy(function ($soal) use ($terpakai) {
                    return $terpakai->has($soal->getKey()) ? 1 : 0;
                });

            $paket = $paket->concat($pilihan->take($jumlah));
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
                    'path_gambar' => $item->path_gambar,
                    'label_opsi' => $label,
                ];
            }

            $percobaan->soalPercobaan()->create([
                'id_soal' => $soal->getKey(),
                'id_topik' => $soal->id_topik,
                'nomor_urut' => $index + 1,
                'versi_soal_snapshot' => $soal->versi,
                'pertanyaan_snapshot' => $soal->pertanyaan,
                'path_gambar_snapshot' => $soal->path_gambar,
                'opsi_snapshot' => $opsi,
                'jawaban_benar_snapshot' => $kunci,
                'penjelasan_snapshot' => $soal->penjelasan_jawaban,
                'metadata_soal_snapshot' => $soal->only([
                    'id_chunk',
                    'tingkat_kesulitan',
                    'level_kognitif',
                    'konsep_target',
                    'subtopik',
                    'kutipan_sumber',
                    'mode_generasi',
                ]),
            ]);
        }
    }
}

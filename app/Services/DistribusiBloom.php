<?php

namespace App\Services;

use InvalidArgumentException;

class DistribusiBloom
{
    private const LEVEL = ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'];

    private const LEVEL_PG = ['C1', 'C2', 'C3', 'C4'];

    private const LEVEL_URAIAN = ['C5', 'C6'];

    public function __construct(
        private DistribusiSoal $distribusi = new DistribusiSoal()
    ) {
    }

    // Blueprint bawaan untuk bank/demo lama. Blueprint NLP tetap dibuat terpisah.
    public function awal(int $jumlah): array
    {
        if ($jumlah < 6) {
            throw new InvalidArgumentException('Minimal enam soal.');
        }

        $kuota = array_fill_keys(self::LEVEL, 1);
        $urutan = ['C3', 'C2', 'C4', 'C1'];

        for ($i = 0; $i < $jumlah - 6; $i++) {
            $kuota[$urutan[$i % count($urutan)]]++;
        }

        return $kuota;
    }

    public function validasi(array $kuota, int $jumlah): bool
    {
        return count($kuota) === count(self::LEVEL)
            && ! array_diff(self::LEVEL, array_keys($kuota))
            && count(array_filter($kuota, fn ($n) => is_int($n) && $n >= 0)) === count(self::LEVEL)
            && array_sum($kuota) === $jumlah;
    }

    public function bobot(array $hasil, string $jenis): ?float
    {
        if ($hasil['mastery'] === null) {
            return null;
        }

        if ($jenis === 'remedial') {
            return 100 - $hasil['mastery'];
        }

        return $hasil['prioritas_penguatan'];
    }

    // Menghasilkan satu komposisi Bloom sesuai target kuota topik.
    // Tidak pernah mengurangi lebih dari satu slot relatif terhadap blueprint awal.
    public function adaptif(
        array $awal,
        int $jumlah,
        array $profil,
        array $stok,
        string $jenis
    ): array {
        $jumlahAwal = array_sum($awal);

        if (! $this->validasi($awal, $jumlahAwal)
            || $jumlahAwal <= 0
            || $jumlah <= 0
            || $jumlah < $jumlahAwal - 1
            || ! in_array($jenis, ['remedial', 'penguatan'], true)) {
            throw new InvalidArgumentException('Blueprint atau target kuota Bloom tidak valid.');
        }

        $bobot = [];
        $batas = [];
        $pemecahSeri = [];

        foreach (self::LEVEL as $level) {
            // Kuota nol pada blueprint awal berarti bukan kandidat distribusi.
            // Kuota nol pada latihan adaptif tidak mengubah blueprint awal.
            if ($awal[$level] === 0 || ! isset($profil[$level])) {
                continue;
            }

            $hasil = $profil[$level];
            $nilai = $this->bobot($hasil, $jenis);

            if ($nilai === null) {
                continue;
            }

            $bobot[$level] = $nilai;
            $batas[$level] = $jenis === 'remedial'
                ? $hasil['jumlah_salah']
                : $hasil['jumlah_bermasalah_total'];

            if ($jenis === 'remedial' && in_array($level, self::LEVEL_PG, true)) {
                $pemecahSeri[$level] = $hasil['prioritas_cbm'] ?? 0;
            }
        }

        $donor = array_keys($bobot);
        usort($donor, function ($a, $b) use ($bobot, $pemecahSeri) {
            if (abs($bobot[$a] - $bobot[$b]) > 1e-10) {
                return $bobot[$a] <=> $bobot[$b];
            }

            // Mastery sama: pertahankan PG dengan kebutuhan CBM lebih tinggi.
            $seri = ($pemecahSeri[$a] ?? 0) <=> ($pemecahSeri[$b] ?? 0);

            return $seri !== 0 ? $seri : strnatcmp($a, $b);
        });

        // 1. Donasi keluar antartopik: pilih satu Bloom dengan kebutuhan terendah.
        // Donor relatif tetap mungkin pada topik yang sudah memenuhi KKM.
        if ($jumlah < $jumlahAwal) {
            foreach ($donor as $level) {
                $kuota = $awal;
                $kuota[$level]--;

                if ($this->layak($awal, $kuota, $jumlah, $stok)) {
                    return $kuota;
                }
            }

            throw new InvalidArgumentException('Tidak ada Bloom yang layak menyumbangkan kuota.');
        }

        // 2. Tambahan dari topik lain: gunakan rumus Largest Remainder STA.
        // Tidak ada donasi internal tambahan untuk topik yang menerima kuota.
        if ($jumlah > $jumlahAwal) {
            $kuota = $this->tambah(
                $awal,
                $jumlah - $jumlahAwal,
                $bobot,
                $batas,
                $stok,
                $pemecahSeri
            );

            if ($this->layak($awal, $kuota, $jumlah, $stok)) {
                return $kuota;
            }

            throw new InvalidArgumentException('Stok Bloom penerima tidak mencukupi tambahan kuota.');
        }

        // 3. Kuota topik tetap: maksimal satu perpindahan internal.
        // Donor internal harus sempurna (W = 0 atau P = 0).
        foreach ($donor as $level) {
            if ($bobot[$level] > 0 || $batas[$level] > 0) {
                continue;
            }

            $kuota = $awal;
            $kuota[$level]--;

            $kuota = $this->tambah(
                $kuota,
                1,
                $bobot,
                $batas,
                $stok,
                $pemecahSeri
            );

            if ($this->layak($awal, $kuota, $jumlah, $stok)) {
                return $kuota;
            }
        }

        // 4. Fallback: tidak ada pasangan donor-penerima yang layak.
        $this->pastikanLayak($awal, $awal, $jumlah, $stok);

        return $awal;
    }

    private function tambah(
        array $kuota,
        int $slot,
        array $bobot,
        array $batas,
        array $stok,
        array $pemecahSeri
    ): array {
        foreach ($batas as $level => $jumlah) {
            // Batas tambahan = min(jawaban bermasalah, stok tersisa).
            $batas[$level] = min($jumlah, max(0, ($stok[$level] ?? 0) - $kuota[$level]));
        }

        $tambahan = $this->distribusi->alokasiTambahan(
            $slot,
            $bobot,
            $batas,
            $pemecahSeri
        );

        foreach ($tambahan as $level => $jumlah) {
            $kuota[$level] += $jumlah;
        }

        return $kuota;
    }

    // Validasi paket sebelum pemilihan soal. Kuota 0 sah pada level adaptif.
    public function layak(array $awal, array $kuota, int $jumlah, array $stok): bool
    {
        if (! $this->validasi($awal, array_sum($awal)) || ! $this->validasi($kuota, $jumlah)) {
            return false;
        }

        $totalPengurangan = 0;

        foreach (self::LEVEL as $level) {
            if (($awal[$level] === 0 && $kuota[$level] > 0)
                || $kuota[$level] > ($stok[$level] ?? 0)) {
                return false;
            }

            $totalPengurangan += max(0, $awal[$level] - $kuota[$level]);
        }

        if ($totalPengurangan > 1 || $jumlah < 1) {
            return false;
        }

        // Pertahankan minimal satu soal dari setiap tipe yang didukung blueprint.
        foreach ([self::LEVEL_PG, self::LEVEL_URAIAN] as $kelompok) {
            $kuotaAwal = array_sum(array_intersect_key($awal, array_flip($kelompok)));
            $kuotaAkhir = array_sum(array_intersect_key($kuota, array_flip($kelompok)));

            if ($kuotaAwal > 0 && $kuotaAkhir === 0) {
                return false;
            }
        }

        return true;
    }

    public function pastikanLayak(array $awal, array $kuota, int $jumlah, array $stok): void
    {
        if (! $this->layak($awal, $kuota, $jumlah, $stok)) {
            throw new InvalidArgumentException(
                'Komposisi Bloom tidak dapat dipenuhi oleh stok soal valid. Hubungi admin.'
            );
        }
    }

    // Batas rencana NLP berasal dari jumlah kandidat yang dilaporkan saat ekstraksi.
    // Bukan jumlah soal fisik di bank; kapasitas bukan jaminan soal pasti lolos NLP.
    public function batasRencana(array $awal, ?array $kapasitas, int $targetMaksimum): array
    {
        $batas = [];

        foreach (self::LEVEL as $level) {
            if ($kapasitas === null) {
                // Materi lama yang tidak menyimpan kapasitas tetap kompatibel.
                $batas[$level] = $awal[$level] > 0 ? $targetMaksimum : 0;
                continue;
            }

            $nilai = $kapasitas[$level] ?? null;

            if (! is_int($nilai) || $nilai < $awal[$level]) {
                throw new InvalidArgumentException('Kapasitas Bloom tidak sesuai blueprint: ' . $level);
            }

            $batas[$level] = $awal[$level] > 0 ? min($nilai, $targetMaksimum) : 0;
        }

        return $batas;
    }

    // Hitung pilihan kuota yang layak SEBELUM membagi kuota antartopik.
    // Dengan demikian, kuota yang tak dapat diterima tidak pernah keluar dari donor.
    public function pilihanKuota(
        array $awal,
        array $profil,
        array $stok,
        string $jenis,
        int $batasTambahan
    ): array {
        $jumlah = array_sum($awal);
        $pilihan = [
            $jumlah => $this->adaptif($awal, $jumlah, $profil, $stok, $jenis),
        ];

        try {
            $pilihan[$jumlah - 1] = $this->adaptif(
                $awal,
                $jumlah - 1,
                $profil,
                $stok,
                $jenis
            );
        } catch (InvalidArgumentException $e) {
            // Tidak boleh menjadi donor jika pengurangan tidak layak.
        }

        for ($tambahan = 1; $tambahan <= $batasTambahan; $tambahan++) {
            try {
                $target = $jumlah + $tambahan;
                $pilihan[$target] = $this->adaptif($awal, $target, $profil, $stok, $jenis);
            } catch (InvalidArgumentException $e) {
                // Tidak ada kapasitas tambahan yang layak.
                break;
            }
        }

        return $pilihan;
    }
}

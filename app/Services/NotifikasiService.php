<?php

namespace App\Services;

use App\Models\Notifikasi;

class NotifikasiService
{
    public function kirim(int $idUser, string $kunci, string $pesan, ?int $idLaporan = null): void
    {
        Notifikasi::firstOrCreate([
            'id_user' => $idUser,
            'kunci_peristiwa' => $kunci,
        ], [
            'id_laporan' => $idLaporan,
            'pesan' => $pesan,
        ]);
    }
}

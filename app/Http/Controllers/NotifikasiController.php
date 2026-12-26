<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\Notifikasi;
use App\Models\PercobaanAsesmen;
use App\Models\User;
use App\Services\AksesPertemuanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    private function pengguna(Request $request): User
    {
        $user = $request->user();
        abort_unless($user && $user->status_akun === 'aktif'
            && in_array($user->role, ['admin', 'mahasiswa'], true), 403);

        return $user;
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->pengguna($request)->notifikasi();
        $belumDibaca = (clone $query)->whereNull('dibaca_pada')->count();
        $daftar = $query->orderByDesc('id_notifikasi')->cursorPaginate(30);

        return response()->json([
            'belum_dibaca' => $belumDibaca,
            'data' => $daftar->getCollection()->map(fn ($item) => [
                'id' => $item->id_notifikasi,
                'pesan' => $item->pesan,
                'dibaca' => $item->dibaca_pada !== null,
                'waktu' => $item->created_at?->format('d/m/Y H:i'),
                'ada_detail' => $item->id_laporan !== null
                    || preg_match('/^(materi|hasil|bank):/', $item->kunci_peristiwa ?? '') === 1,
            ]),
            'cursor' => $daftar->nextCursor()?->encode(),
        ]);
    }

    public function baca(Request $request, int $id): JsonResponse
    {
        $user = $this->pengguna($request);
        $item = $user->notifikasi()->findOrFail($id);
        $tujuan = $this->tujuan($user, $item);

        if ($item->dibaca_pada === null) {
            $item->update(['dibaca_pada' => now()]);
        }

        return response()->json(['berhasil' => true] + $tujuan);
    }

    private function tujuan(User $user, Notifikasi $item): array
    {
        if ($item->id_laporan !== null) {
            $laporan = $item->laporan;
            if (! $laporan) {
                return ['detail' => 'Laporan tidak lagi tersedia.'];
            }

            if ($user->isAdmin()) {
                return ['url' => route('laporan.show', $laporan, false)];
            }

            abort_unless($user->mahasiswa && (string) $laporan->nrp_pelapor === (string) $user->mahasiswa->nrp, 403);
            $status = match ($laporan->status_laporan) {
                'selesai' => 'Selesai',
                'menunggu_admin' => 'Menunggu keputusan admin',
                'gagal' => 'Pemeriksaan belum berhasil',
                default => 'Sedang menunggu atau diperiksa',
            };
            $keputusan = null;
            if ($laporan->status_laporan === 'selesai') {
                $akhir = $laporan->pemeriksaan()->whereNotNull('keputusan_akhir')->latest('pemeriksaan_ke')->first();
                $keputusan = match ($akhir?->keputusan_akhir) {
                    'keep' => 'Soal dipertahankan setelah pemeriksaan.',
                    'disable' => 'Soal dinonaktifkan untuk latihan berikutnya.',
                    'revise' => 'Perbaikan soal diterapkan untuk latihan berikutnya.',
                    default => 'Laporan telah ditutup.',
                };
            }

            return ['detail' => "Laporan #{$laporan->getKey()} — {$status}. " . ($keputusan ?? 'Keputusan akhir belum tersedia.') . ' Nilai dan jawaban historis tidak diubah oleh laporan.'];
        }

        $kunci = $item->kunci_peristiwa ?? '';
        if ($user->isAdmin() && preg_match('/^bank:(\d+):[a-f0-9-]+:(completed|failed|paused|attention)$/i', $kunci, $match)) {
            $materi = Materi::find($match[1]);
            return $materi ? ['url' => route('materi.show', $materi, false)] : ['detail' => 'Materi tidak lagi tersedia.'];
        }

        if (! $user->isAdmin() && $user->mahasiswa) {
            if (preg_match('/^hasil:(\d+):final$/', $kunci, $match)) {
                $hasil = PercobaanAsesmen::find($match[1]);
                if ($hasil && (string) $hasil->nrp_mahasiswa === (string) $user->mahasiswa->nrp && $hasil->status_hasil === 'final') {
                    return ['url' => route('latihan.hasil', $hasil, false)];
                }
            }

            if (preg_match('/^materi:(\d+):terbit$/', $kunci, $match)) {
                $materi = Materi::find($match[1]);
                if ($materi && $materi->status_materi === 'published' && $materi->pertemuan
                    && app(AksesPertemuanService::class)->bolehAkses($user->mahasiswa, $materi->pertemuan)) {
                    return ['url' => route('latihan.detail', $materi->pertemuan, false)];
                }
                return ['detail' => 'Materi belum dapat diakses. Selesaikan prasyarat latihan terlebih dahulu.'];
            }
        }

        return ['detail' => $item->pesan];
    }

    public function bacaSemua(Request $request): JsonResponse
    {
        $this->pengguna($request)->notifikasi()->whereNull('dibaca_pada')->update([
            'dibaca_pada' => now(),
        ]);

        return response()->json(['berhasil' => true]);
    }
}

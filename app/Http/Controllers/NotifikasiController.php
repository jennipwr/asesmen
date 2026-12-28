<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\Notifikasi;
use App\Models\PercobaanAsesmen;
use App\Models\Pertemuan;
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
        $user = $this->pengguna($request);
        $query = $user->notifikasi();
        $belumDibaca = (clone $query)->whereNull('dibaca_pada')->count();
        $daftar = $query->with(['laporan.soalPercobaan.percobaan.pertemuan', 'laporan.pelapor.user'])
            ->orderByDesc('id_notifikasi')->cursorPaginate(30);

        $materiIds = [];
        $hasilIds = [];

        foreach ($daftar->getCollection() as $item) {
            $kunci = $item->kunci_peristiwa ?? '';

            if (preg_match('/^(materi|bank):(\d+):/', $kunci, $match)) {
                $materiIds[] = (int) $match[2];
            } elseif (preg_match('/^hasil:(\d+):final$/', $kunci, $match)) {
                $hasilIds[] = (int) $match[1];
            }
        }

        $materi = Materi::with('pertemuan')->whereKey(array_unique($materiIds))->get()->keyBy('id_materi');
        $hasil = PercobaanAsesmen::with('pertemuan')->whereKey(array_unique($hasilIds))
            ->where('nrp_mahasiswa', $user->mahasiswa?->nrp)->get()->keyBy('id_percobaan');

        return response()->json([
            'belum_dibaca' => $belumDibaca,
            'data' => $daftar->getCollection()->map(fn ($item) => [
                'id' => $item->id_notifikasi,
                'pesan' => $this->pesanInformatif($user, $item, $materi, $hasil),
                'jenis' => $this->jenisNotifikasi($item),
                'dibaca' => $item->dibaca_pada !== null,
                'waktu' => $item->created_at?->format('d/m/Y H:i'),
                'ada_detail' => $item->id_laporan !== null
                    || preg_match('/^(materi|hasil|bank):/', $item->kunci_peristiwa ?? '') === 1,
            ]),
            'cursor' => $daftar->nextCursor()?->encode(),
        ]);
    }

    private function labelPertemuan(?Pertemuan $pertemuan): ?string
    {
        if (! $pertemuan) {
            return null;
        }

        $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);

        return "Pertemuan {$nomor} — {$pertemuan->judul_pertemuan}";
    }

    private function jenisNotifikasi(Notifikasi $item): ?string
    {
        $kunci = $item->kunci_peristiwa ?? '';

        if ($item->id_laporan !== null) {
            return 'laporan';
        }

        if (preg_match('/^bank:\d+:[^:]+:(completed|failed|paused|attention)$/', $kunci, $match)) {
            return $match[1] === 'completed' ? 'bank' : 'perhatian';
        }

        return match (true) {
            str_starts_with($kunci, 'materi:') => 'materi',
            str_starts_with($kunci, 'hasil:') => 'hasil',
            default => null,
        };
    }

    private function pesanInformatif(User $user, Notifikasi $item, $materi, $hasil): string
    {
        $kunci = $item->kunci_peristiwa ?? '';

        if ($item->id_laporan !== null) {
            $laporan = $item->laporan;

            if (! $laporan || (! $user->isAdmin()
                && (! $user->mahasiswa || (string) $laporan->nrp_pelapor !== (string) $user->mahasiswa->nrp))) {
                return $item->pesan;
            }

            $soal = $laporan->soalPercobaan;
            $label = $this->labelPertemuan($soal?->percobaan?->pertemuan);
            $konteks = $label ? "{$label}" : '';

            if ($soal?->nomor_urut) {
                $konteks .= ($konteks ? ', ' : '') . 'soal nomor ' . $soal->nomor_urut;
            }

            if ($user->isAdmin() && $laporan->pelapor?->user?->nama) {
                $konteks .= ($konteks ? ' · ' : '') . 'Pelapor: ' . $laporan->pelapor->user->nama;
            }

            return $item->pesan . ($konteks ? ' ' . $konteks . '.' : '');
        }

        if (preg_match('/^materi:(\d+):terbit$/', $kunci, $match) && ! $user->isAdmin()) {
            $data = $materi->get((int) $match[1]);
            $label = $this->labelPertemuan($data?->pertemuan);

            return $label ? "Materi {$label} telah dipublikasikan." : $item->pesan;
        }

        if (preg_match('/^hasil:(\d+):final$/', $kunci, $match) && ! $user->isAdmin()) {
            $data = $hasil->get((int) $match[1]);
            $label = $this->labelPertemuan($data?->pertemuan);

            if (! $label) {
                return $item->pesan;
            }

            $jenis = match ($data->jenis_latihan ?? $data->tipe_percobaan) {
                'awal' => 'latihan awal',
                'remedial' => 'latihan remedial',
                'penguatan' => 'latihan penguatan',
                'mandiri' => 'latihan mandiri',
                default => 'latihan',
            };

            return "Penilaian {$jenis} {$label} (Percobaan ke-{$data->percobaan_ke}) telah selesai. Hasil asesmen tersedia.";
        }

        if ($user->isAdmin() && preg_match('/^bank:(\d+):[^:]+:(completed|failed|paused|attention)$/', $kunci, $match)) {
            $data = $materi->get((int) $match[1]);
            $label = $this->labelPertemuan($data?->pertemuan);

            if (! $label) {
                return $item->pesan;
            }

            return match ($match[2]) {
                'completed' => "Generasi bank soal {$label} telah selesai. Periksa hasil dan kecukupan stok soal.",
                'failed' => "Generasi bank soal {$label} gagal. Periksa status pekerjaan NLP.",
                'paused' => "Generasi bank soal {$label} dijeda. Periksa status pekerjaan NLP untuk melanjutkan generasi.",
                'attention' => "Pengisian stok bank soal {$label} memerlukan perhatian. Periksa status pekerjaan NLP.",
            };
        }

        return $item->pesan;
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
                return ['url' => route('laporan.index', ['buka_laporan' => $laporan->getKey()], false)];
            }

            abort_unless($user->mahasiswa && (string) $laporan->nrp_pelapor === (string) $user->mahasiswa->nrp, 403);
            $soal = $laporan->soalPercobaan;
            $percobaan = $soal?->percobaan;

            if ($percobaan
                && (string) $percobaan->nrp_mahasiswa === (string) $user->mahasiswa->nrp
                && $percobaan->status_percobaan === 'selesai'
                && $percobaan->status_hasil === 'final'
                && $percobaan->pertemuan?->tampilkan_tinjauan_jawaban) {
                return ['url' => route('latihan.hasil', [
                    'percobaan' => $percobaan->getKey(),
                    'buka_laporan' => $soal->getKey(),
                ], false)];
            }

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

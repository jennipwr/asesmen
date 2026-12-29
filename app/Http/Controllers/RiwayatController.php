<?php
namespace App\Http\Controllers;

use App\Models\Pertemuan;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    private function data(Request $request)
    {
        $m = $request->user()->mahasiswa()->firstOrFail();
        $filter = $request->validate([
            'pertemuan' => 'nullable|integer|min:1',
            'tanggal' => 'nullable|in:semua,7,30,hari_ini',
            'urut' => 'nullable|in:terbaru,nomor',
            'arsip' => 'nullable|in:aktif,arsip,semua',
        ]);
        $semua = $m->percobaan()->with(['pertemuan', 'hasilTopik', 'sumber.hasilTopik'])
            ->orderBy('percobaan_ke')->get();
        $progres = $m->progres()->get()->keyBy('id_pertemuan');
        $tanggal = $filter['tanggal'] ?? 'semua';
        $batas = match ($tanggal) {
            'hari_ini' => now()->startOfDay(),
            '7', '30' => now()->subDays((int) $tanggal - 1)->startOfDay(),
            default => null,
        };
        $cocok = fn ($p) => !$batas || ($p->waktu_selesai ?? $p->waktu_mulai)?->gte($batas);
        $final = fn ($p) => $p->status_percobaan === 'selesai' && $p->status_hasil === 'final' && $p->nilai_akhir !== null;
        $status = function ($items) use ($progres) {
            $p = $items->last();
            $pr = $progres->get($p->id_pertemuan);
            return match (true) {
                $p->status_percobaan === 'dikerjakan' => ['Belum selesai', 'progress'],
                in_array($p->status_hasil, ['sementara', 'belum_dinilai'], true) => ['Menunggu penilaian', 'progress'],
                (bool) $pr?->perlu_remedial => ['Perlu remedial', 'remedial'],
                $pr?->status_penguasaan === 'tuntas' => ['Memenuhi ketuntasan', 'success'],
                default => ['Riwayat latihan', 'neutral'],
            };
        };
        return compact('semua', 'filter', 'tanggal', 'cocok', 'final', 'status');
    }

    public function index(Request $request)
    {
        extract($this->data($request));
        $semua = $semua->filter(function ($percobaan) use ($filter) {
            return match ($filter['arsip'] ?? 'aktif') {
                'arsip' => $percobaan->pertemuan?->status_pertemuan === 'archived',
                'semua' => true,
                default => $percobaan->pertemuan?->status_pertemuan === 'published',
            };
        });

        $groups = $semua->groupBy('id_pertemuan');
        $daftarPertemuan = $semua->pluck('pertemuan')->filter()->unique('id_pertemuan')->sortBy('nomor_pertemuan');
        $riwayat = $groups->filter(fn ($items, $id) => (empty($filter['pertemuan']) || $id == $filter['pertemuan']) && $items->contains($cocok))
            ->map(fn ($items) => ['pertemuan' => $items->first()->pertemuan, 'jumlah' => $items->count(), 'terakhir' => $items->map(fn ($p) => $p->waktu_selesai ?? $p->waktu_mulai)->max(), 'hasil' => $items->filter($final)->last(), 'status' => $status($items)]);
        $riwayat = ($filter['urut'] ?? '') === 'nomor' ? $riwayat->sortBy('pertemuan.nomor_pertemuan') : $riwayat->sortByDesc('terakhir');
        $mahasiswa = $request->user()->mahasiswa()->firstOrFail();
        $kartu = app(\App\Services\AksesPertemuanService::class)->kartuPertemuan($mahasiswa);
        $hasilFinal = $mahasiswa->percobaan()
            ->where('status_percobaan', 'selesai')
            ->where('status_hasil', 'final')
            ->whereNotNull('nilai_akhir')
            ->whereNotNull('batas_penguasaan_snapshot')
            ->whereIn('id_pertemuan', $kartu->pluck('pertemuan.id_pertemuan'))
            ->orderByDesc('percobaan_ke')
            ->orderByDesc('id_percobaan')
            ->get()
            ->unique('id_pertemuan')
            ->keyBy('id_pertemuan');

        $grafik = $kartu->map(function ($item) use ($hasilFinal) {
            $hasil = $hasilFinal->get($item['pertemuan']->getKey());

            return [
                'nomor' => $item['nomor'],
                'judul' => $item['pertemuan']->judul_pertemuan,
                'nilai' => $hasil?->nilai_akhir,
                'kkm' => $hasil?->batas_penguasaan_snapshot ?? $item['pertemuan']->batas_penguasaan,
                'jenis' => $hasil?->jenis_latihan ?? $hasil?->tipe_percobaan,
                'percobaan' => $hasil?->percobaan_ke,
            ];
        })->values();
        $adaHasilFinal = $grafik->contains(fn ($p) => $p['nilai'] !== null);
        $terbaru = $semua->sortByDesc(fn ($p) => $p->updated_at ?? $p->waktu_mulai)->first();

        return view('mahasiswa.riwayat', compact(
            'riwayat', 'daftarPertemuan', 'filter', 'tanggal', 'grafik', 'adaHasilFinal', 'terbaru'
        ));
    }

    public function show(Request $request, Pertemuan $pertemuan)
    {
        extract($this->data($request));
        $items = $semua->where('id_pertemuan', $pertemuan->getKey())->values();
        abort_if($items->isEmpty(), 404);
        $hasil = $items->filter($final)->last();
        $status = $status($items);
        $percobaan = $items->filter($cocok)->values();
        $grafik = $percobaan->filter($final)->values();
        return view('mahasiswa.riwayat-detail', compact('pertemuan', 'hasil', 'status', 'percobaan', 'grafik', 'tanggal'));
    }
}

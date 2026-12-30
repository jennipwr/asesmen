<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Services\GenerasiStokNlp;
use App\Services\StokBankNlp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class ProgresBankRingkasController extends Controller
{
    public function __invoke(Materi $materi, StokBankNlp $stok, GenerasiStokNlp $generasi)
    {
        $id = $materi->getKey();
        $aktif = fn () => DB::table('job_bank_nlp')
            ->where('id_materi', $id)
            ->whereIn('status', ['baru', 'queued', 'processing', 'paused'])
            ->latest('created_at')
            ->first();

        try {
            $job = $aktif();
            $data = [];

            if ($job && $job->status !== 'baru') {
                $response = Http::baseUrl(config('nlp.base_url'))
                    ->connectTimeout(2)
                    ->timeout(4)
                    ->get('/jobs/' . $job->id);

                if ($response->successful()) {
                    $data = $response->json();
                }
            }

            return DB::transaction(function () use ($id, $aktif, $job, $data, $stok, $generasi) {
                $materi = Materi::lockForUpdate()->findOrFail($id);

                if (! in_array($materi->status_materi, ['draft', 'published'], true)) {
                    return response()->json(['status' => 'idle']);
                }

                $sekarang = $aktif();
                $terakhir = DB::table('job_bank_nlp')
                    ->where('id_materi', $id)
                    ->latest('created_at')
                    ->first();

                $menunggu = $materi->status_materi === 'draft'
                    ? $generasi->infoTambahan($id)
                    : null;

                if (! $sekarang && ! $menunggu
                    && (! $terakhir || $materi->status_materi !== 'draft')) {
                    return response()->json(['status' => 'idle']);
                }

                $status = $sekarang?->status
                    ?? ($menunggu ? 'menunggu_tambahan' : $terakhir?->status);
                $progress = [];
                $quota = [];

                if ($sekarang && $sekarang->id === $job?->id) {
                    $statusApi = $data['status'] ?? null;

                    // Terminal Flask belum berarti hasil sudah diimpor ke Laravel.
                    if (in_array($statusApi, ['queued', 'processing', 'paused'], true)) {
                        $status = $statusApi;
                        $progress = $data['progress'] ?? [];
                    }
                    $quota = json_decode($sekarang->payload, true)['quota'] ?? [];
                }

                $cells = $stok->materi($materi, 2);
                $target = $terpenuhi = 0;

                foreach ($cells as $key => $cell) {
                    $target += $cell['target'];
                    $tambahan = max(0, min(
                        (int) ($quota[$key] ?? 0),
                        (int) ($progress[$key] ?? 0)
                    ));
                    $terpenuhi += min($cell['target'], $cell['tersedia'] + $tambahan);
                }

                $kurang = array_sum(array_column($cells, 'kurang'));

                if ($status === 'completed' && $kurang > 0) {
                    $status = 'completed_partial';
                }

                return response()->json([
                    'status' => $status,
                    'target' => $target,
                    'terpenuhi' => $terpenuhi,
                    'persen' => $target ? (int) floor(100 * $terpenuhi / $target) : 0,
                    'checkpoint' => true,
                    'cadangan' => $kurang,
                    'tambahan_ke' => (int) ($sekarang?->tambahan_ke ?? 0),
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json(['status' => 'unavailable'], 503);
        }
    }
}

<?php
namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\Pertemuan;
use App\Services\GenerasiStokNlp;
use App\Services\NlpClient;
use App\Services\StokBankNlp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BankNlpController extends Controller
{
    public function __invoke(Request $request, Materi $materi, GenerasiStokNlp $gen, StokBankNlp $stok)
    {
        $data = $request->validate(['aksi' => 'required|in:ajukan,pantau,lanjut,terbit', 'faktor' => 'sometimes|integer|in:1,2']);
        abort_unless($materi->nlp_registry_version && $materi->status_materi === 'draft', 409);
        $id = $materi->getKey();
        $aktif = fn () => DB::table('job_bank_nlp')->where('id_materi', $id)->whereIn('status', ['baru','queued','processing','paused'])->first();
        try {
            $job = $aktif();
            if ($data['aksi'] === 'terbit') {
                DB::transaction(function () use ($materi, $stok, $aktif, $gen, $id) {
                    $p = Pertemuan::lockForUpdate()->findOrFail($materi->id_pertemuan);
                    $m = Materi::lockForUpdate()->findOrFail($materi->getKey());
                    abort_unless($p->status_pertemuan === 'draft' && $p->materi()->count() === 1 && !$p->percobaan()->exists() && !$aktif(), 409);
                    abort_if($gen->infoTambahan($id) !== null, 409, 'Pembentukan tambahan masih dijadwalkan.');
                    abort_if(array_sum(array_column($stok->materi($m, 1), 'kurang')) > 0, 422, 'Stok minimum belum cukup.');
                    $m->update(['status_materi' => 'published']);
                    $p->update(['status_pertemuan' => 'published']);
                });
                return response()->json(['url' => route('materi.show', $materi)]);
            }
            if ($data['aksi'] === 'ajukan' || ($job && $job->status === 'baru')) $gen->ajukan($id, (int) ($data['faktor'] ?? 2));
            $job = $aktif();
            if ($data['aksi'] === 'lanjut' && $job) $gen->lanjut($id, $job->id);
            $terakhir = DB::table('job_bank_nlp')->where('id_materi', $id)->latest('created_at')->first();
            $hasil = $job ? $gen->sinkron($id, $job->id) : ['status' => $terakhir?->status ?? 'idle'];
            // Snapshot konsisten: jangan menghitung checkpoint job yang sudah diimpor.
            return DB::transaction(function () use ($materi, $stok, $gen, $id, $aktif, $job, $hasil) {
                $materi = Materi::lockForUpdate()->findOrFail($id);
                $jobSekarang = $aktif();
                $terakhir = DB::table('job_bank_nlp')->where('id_materi', $id)->latest('created_at')->first();

                if (! $jobSekarang || $jobSekarang?->id !== $job?->id
                    || $jobSekarang->status !== $hasil['status']) {
                    $hasil = ['status' => $jobSekarang?->status ?? $terakhir?->status ?? 'idle'];
                }

                $job = $jobSekarang;
                $tambahanOtomatis = $gen->infoTambahan($id);
                if (! $job && $tambahanOtomatis) {
                    $hasil['status'] = 'menunggu_tambahan';
                    $hasil['tambahan_otomatis'] = $tambahanOtomatis;
                }

                $hasil['tambahan_ke'] = (int) ($job?->tambahan_ke ?? $terakhir?->tambahan_ke ?? 0);
                $cells = $stok->materi($materi, 2);
                $aktifSekarang = in_array($hasil['status'], ['baru', 'queued', 'processing', 'paused'], true);
                $quota = $job ? (json_decode($job->payload, true)['quota'] ?? []) : [];
                $rows = [];
                $tersimpan = $sementara = $minimum = $target = $terpenuhi = 0;
                foreach ($cells as $cell => $baris) {
                    $ref = substr($cell, 0, strrpos($cell, '|'));
                    $tambahan = $aktifSekarang ? max(0, min((int) ($quota[$cell] ?? 0), (int) ($hasil['progress'][$cell] ?? 0))) : 0;
                    $rows[$ref] ??= ['tersimpan' => 0, 'sementara' => 0, 'minimum' => 0];
                    $rows[$ref]['tersimpan'] += $baris['tersedia'];
                    $rows[$ref]['sementara'] += $tambahan;
                    $rows[$ref]['minimum'] += $baris['minimum'];
                    $tersimpan += $baris['tersedia'];
                    $sementara += $tambahan;
                    $minimum += $baris['minimum'];
                    $target += $baris['target'];
                    $terpenuhi += min($baris['target'], $baris['tersedia'] + $tambahan);
                }
                $bank = \App\Models\Soal::query()
                    ->whereHas('topik', fn ($query) => $query->where('id_materi', $id));
                $totalTersimpan = (clone $bank)->count();
                $nlpTersimpan = (clone $bank)->where('sumber_soal', 'nlp')->count();

                $hasil['ringkasan'] = compact(
                    'rows', 'tersimpan', 'sementara', 'minimum', 'target', 'terpenuhi',
                    'totalTersimpan', 'nlpTersimpan'
                );
                return response()->json($hasil + [
                    'kurang' => array_sum(array_column($stok->materi($materi, 1), 'kurang')),
                    'cadangan' => array_sum(array_column($cells, 'kurang')),
                ]);
            });
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => NlpClient::pesan($e)], 422);
        }
    }
}

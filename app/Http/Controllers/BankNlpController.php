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
                DB::transaction(function () use ($materi, $stok, $aktif) {
                    $p = Pertemuan::lockForUpdate()->findOrFail($materi->id_pertemuan);
                    $m = Materi::lockForUpdate()->findOrFail($materi->getKey());
                    abort_unless($p->status_pertemuan === 'draft' && $p->materi()->count() === 1 && !$p->percobaan()->exists() && !$aktif(), 409);
                    abort_if(array_sum(array_column($stok->materi($m, 1), 'kurang')) > 0, 422, 'Stok minimum belum cukup.');
                    $m->update(['status_materi' => 'published']);
                    $p->update(['status_pertemuan' => 'published']);
                });
                return response()->json(['url' => route('materi.show', $materi)]);
            }
            if ($data['aksi'] === 'ajukan' || ($job && $job->status === 'baru')) $gen->ajukan($id, (int) ($data['faktor'] ?? 1));
            $job = $aktif();
            if ($data['aksi'] === 'lanjut' && $job) $gen->lanjut($id, $job->id);
            $hasil = $job ? $gen->sinkron($id, $job->id) : ['status' => 'idle'];
            return response()->json($hasil + ['kurang' => array_sum(array_column($stok->materi($materi->fresh(), 1), 'kurang')), 'cadangan' => array_sum(array_column($stok->materi($materi->fresh(), 2), 'kurang'))]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => NlpClient::pesan($e)], 422);
        }
    }
}

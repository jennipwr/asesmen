<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\StokBankNlp;

class ProgresBankRingkasController extends Controller
{
    public function __invoke(Materi $materi, StokBankNlp $stok)
    {
        $job = DB::table('job_bank_nlp')->where('id_materi', $materi->getKey())
            ->whereIn('status', ['baru', 'queued', 'processing', 'paused'])->latest('created_at')->first();
        if (! $job) {
            return response()->json(['status' => 'idle']);
        }
        try {
            $data = Http::baseUrl(config('nlp.base_url'))->connectTimeout(2)->timeout(4)
                ->get('/jobs/'.$job->id)->throw()->json();
            $cells = $stok->materi($materi, 2);
            $quota = json_decode($job->payload, true)['quota'] ?? [];
            $target = $terpenuhi = 0;
            foreach ($cells as $key => $cell) {
                $target += $cell['target'];
                $tambahan = max(0, min((int) ($quota[$key] ?? 0), (int) ($data['progress'][$key] ?? 0)));
                $terpenuhi += min($cell['target'], $cell['tersedia'] + $tambahan);
            }
            return response()->json([
                'status' => $data['status'],
                'target' => $target,
                'terpenuhi' => $terpenuhi,
                'persen' => $target ? (int) floor(100 * $terpenuhi / $target) : 0,
                'checkpoint' => is_array($data['progress'] ?? null),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'unavailable'], 503);
        }
    }
}

<?php
namespace App\Console\Commands;

use App\Models\Materi;
use App\Services\GenerasiStokNlp;
use App\Services\StokBankNlp;
use Illuminate\Console\Command;

class KelolaBankNlp extends Command
{
    protected $signature = 'nlp:bank {materi} {aksi=cek} {--faktor=1} {--job=}';
    protected $description = 'Periksa stok atau kelola job generasi NLP';
    public function handle(StokBankNlp $stok, GenerasiStokNlp $gen): int
    {
        try {
            $id = (int) $this->argument('materi'); $f = (int) $this->option('faktor');
            switch ($this->argument('aksi')) {
                case 'cek':
                    $rows = $stok->materi(Materi::findOrFail($id), $f);
                    $this->table(['Topik|Bloom','Minimum','Target','Tersedia','Kurang'], array_map(fn ($k, $r) => [$k, ...array_values($r)], array_keys($rows), $rows));
                    $this->info('Total kekurangan: '.array_sum(array_column($rows, 'kurang'))); break;
                case 'ajukan': $this->info($gen->ajukan($id, $f) ?? 'Stok cukup.'); break;
                case 'sinkron': $this->line(json_encode($gen->sinkron($id, (string) $this->option('job')), JSON_PRETTY_PRINT)); break;
                case 'lanjut': $gen->lanjut($id, (string) $this->option('job')); $this->info('Job dilanjutkan.'); break;
                default: throw new \RuntimeException('Aksi tidak dikenal.');
            }
            return self::SUCCESS;
        } catch (\Throwable $e) { $this->error($e->getMessage()); return self::FAILURE; }
    }
}

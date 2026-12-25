<?php

namespace App\Console\Commands;

use App\Services\SimpanBlueprintNlp;
use Illuminate\Console\Command;

class AturBlueprintNlp extends Command
{
    protected $signature = 'nlp:blueprint {materi} {--jumlah=}';
    protected $description = 'Simpan rekomendasi blueprint Bloom untuk materi NLP draft';

    public function handle(SimpanBlueprintNlp $service): int
    {
        $id = filter_var($this->argument('materi'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $opsi = $this->option('jumlah');
        $jumlah = $opsi === null ? null : filter_var($opsi, FILTER_VALIDATE_INT, ['options' => ['min_range' => 6, 'max_range' => 8]]);
        if (!$id || $jumlah === false) { $this->error('ID atau jumlah soal tidak valid.'); return self::FAILURE; }
        $hasil = $service->simpan($id, $jumlah);
        $rows = [];
        foreach ($hasil as $t) {
            $q = $t['blueprint'];
            $rows[] = [$t['nama_topik'], ...array_map(fn ($i) => $q['C'.$i], range(1, 6)), array_sum($q)];
        }
        $this->table(['Topik','C1','C2','C3','C4','C5','C6','Total'], $rows);
        $this->info('Blueprint tersimpan. Total soal: '.array_sum(array_column($rows, 7)));
        return self::SUCCESS;
    }
}

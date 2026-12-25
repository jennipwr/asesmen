<?php
// Uji guard secara terisolasi, tanpa database atau HTTP.
namespace App\Models {
    class Materi {
        public function __construct(public $status_materi, public $status_pemrosesan = 'berhasil', public $nlp_job_id = 'job', public $nlp_registry_version = 'v1') {}
    }
}
namespace {
    require __DIR__.'/../app/Services/StokBankNlp.php';
    $stok = new App\Services\StokBankNlp;
    foreach ([['draft','berhasil','job','v1',true],['published','berhasil','job','v1',true],['archived','berhasil','job','v1',false],['published','diproses','job','v1',false],['published','berhasil',null,'v1',false],['published','berhasil','job',null,false]] as $i => [$status,$proses,$job,$registry,$expected]) {
        $ok = true;
        try { $stok->pastikanSiap(new App\Models\Materi($status,$proses,$job,$registry)); } catch (RuntimeException $e) { $ok = false; }
        if ($ok !== $expected) throw new LogicException('Guard gagal: '.$i);
        echo "Guard $i ($status): OK\n";
    }
    echo "6 uji status materi berhasil.\n";
}

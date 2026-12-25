<?php

namespace Tests\Feature;

use App\Models\GenerasiBankMateri;
use App\Models\Materi;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MateriDemoFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        Storage::fake('local');
        DB::statement("CREATE TABLE pertemuan (id_pertemuan INTEGER PRIMARY KEY, nomor_pertemuan INTEGER UNIQUE, judul_pertemuan TEXT, batas_penguasaan INTEGER DEFAULT 70, status_pertemuan TEXT DEFAULT 'draft', jumlah_soal_awal INTEGER DEFAULT 20, created_at TEXT, updated_at TEXT)");
        DB::statement("CREATE TABLE materi (id_materi INTEGER PRIMARY KEY, id_pertemuan INTEGER, judul_materi TEXT, deskripsi TEXT, nama_file_asli TEXT, path_file TEXT, tipe_file TEXT, status_pemrosesan TEXT DEFAULT 'belum_diproses', status_materi TEXT DEFAULT 'draft', pesan_error TEXT, created_at TEXT, updated_at TEXT)");
        DB::statement("CREATE TABLE topik_materi (id_topik INTEGER PRIMARY KEY, id_materi INTEGER, nama_topik TEXT, subtopik_json TEXT, blueprint_bloom_json TEXT, urutan_topik INTEGER, kuota_soal_awal INTEGER DEFAULT 0, created_at TEXT, updated_at TEXT)");
        DB::statement("CREATE TABLE soal (id_soal INTEGER PRIMARY KEY, id_topik INTEGER, pertanyaan TEXT, sumber_soal TEXT, penjelasan_jawaban TEXT, status_validasi TEXT, is_aktif INTEGER, versi INTEGER, subtopik TEXT, level_kognitif TEXT, konsep_target TEXT, tipe_soal TEXT, rubrik_json TEXT, jawaban_acuan TEXT, created_at TEXT, updated_at TEXT)");
        DB::statement("CREATE TABLE opsi_soal (id_opsi INTEGER PRIMARY KEY, id_soal INTEGER, label_opsi TEXT, isi_opsi TEXT, is_benar INTEGER, created_at TEXT, updated_at TEXT)");
        foreach (['0001_01_01_000002_create_jobs_table.php', '2026_11_12_000001_create_generasi_bank_materi_table.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }

        $admin = new User(['nama' => 'Admin Uji', 'role' => 'admin', 'status_akun' => 'aktif']);
        $admin->id_user = 1;
        $this->actingAs($admin);
    }

    public function test_demo_upload_and_durable_bank_generation(): void
    {
        $this->get(route('materi.create'))->assertOk()->assertSee('Pilih nomor')
            ->assertSee('<option value="1">1</option>', false)
            ->assertSee('<option value="16">16</option>', false)
            ->assertDontSee('<datalist', false);
        $data = ['nomor_pertemuan' => 3, 'judul_pertemuan' => 'Pemodelan Proses Bisnis'];

        $this->postJson(route('materi.demo.ekstraksi'), $data + [
            'file' => UploadedFile::fake()->createWithContent('materi.ppt', 'PowerPoint lama'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        $hasil = $this->postJson(route('materi.demo.ekstraksi'), $data + [
            'file' => UploadedFile::fake()->createWithContent('materi.pdf', "%PDF-1.4\n%%EOF"),
        ])->assertCreated()->assertJsonCount(3, 'topik')->assertJsonPath('durasi', 10);
        $this->assertDatabaseCount('materi', 0);

        $input = ['token' => $hasil->json('token'), 'minimum_per_topik' => 6, 'kkm' => 75, 'kunci_pertemuan_berikutnya' => true, 'tampilkan_tinjauan_jawaban' => true];
        $this->postJson(route('materi.demo.mulai'), $input)->assertConflict();
        $this->travel(11)->seconds();
        $this->postJson(route('materi.demo.mulai'), $input + ['bloom' => [['C1' => 7]]])->assertUnprocessable();
        $input['bloom'] = array_fill(0, 3, ['C1'=>1,'C2'=>1,'C3'=>1,'C4'=>1,'C5'=>2,'C6'=>1]);
        $this->postJson(route('materi.demo.mulai'), $input)->assertAccepted();
        $this->postJson(route('materi.demo.mulai'), $input)->assertAccepted();
        $this->assertDatabaseCount('materi', 1);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('soal', 0);
        $materi = Materi::firstOrFail();
        $this->assertSame('draft', $materi->status_materi);
        Storage::disk('local')->assertExists($materi->path_file);
        $this->assertSame(7, GenerasiBankMateri::firstOrFail()->kuota_per_topik);
        $this->assertSame($input['bloom'][0], $materi->topik()->orderBy('urutan_topik')->first()->blueprint_bloom_json);

        $this->get(route('materi.index'))->assertOk()->assertSee('Membentuk bank soal');
        $this->get(route('materi.show', $materi))->assertOk()->assertSee('Sedang membentuk bank soal');
        $this->travel(30)->seconds();
        $this->getJson(route('materi.demo.status', $materi))->assertJsonPath('persentase', 50);
        $this->assertDatabaseCount('soal', 0);
        $this->travel(31)->seconds();

        $this->artisan('queue:work database --queue=materi-demo --once')->assertSuccessful();
        $this->getJson(route('materi.demo.status', $materi))
            ->assertJsonPath('status', 'berhasil')->assertJsonPath('persentase', 100);
        $this->assertDatabaseCount('soal', 54);
        $this->assertDatabaseCount('opsi_soal', 144);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseHas('pertemuan', [
            'nomor_pertemuan' => 3, 'status_pertemuan' => 'published',
            'jumlah_soal_awal' => 21, 'batas_penguasaan' => 75,
        ]);
        $this->assertSame([7, 7, 7], $materi->topik()->orderBy('urutan_topik')->pluck('kuota_soal_awal')->all());
        $this->assertSame(36, DB::table('opsi_soal')->where('is_benar', 1)->distinct()->count('id_soal'));
        $bank = route('bank.pertemuan', $materi->pertemuan);
        $this->get(route('materi.show', $materi))->assertOk()
            ->assertSee('Bank soal berhasil dibuat')->assertSee($bank);
        $this->get($bank)->assertOk()->assertSee('Elemen BPMN');
    }

    public function test_discarded_upload_does_not_create_material(): void
    {
        $upload = $this->postJson(route('materi.demo.ekstraksi'), [
            'nomor_pertemuan' => 4,
            'judul_pertemuan' => 'Materi sementara',
            'file' => UploadedFile::fake()->createWithContent('materi.pdf', "%PDF-1.4\n%%EOF"),
        ])->assertCreated();
        $token = $upload->json('token');
        $this->assertCount(1, Storage::disk('local')->files('materi-demo-sementara'));
        $this->postJson(route('materi.demo.buang'), ['token' => $token])->assertNoContent();
        $this->assertCount(0, Storage::disk('local')->files('materi-demo-sementara'));
        $this->assertDatabaseCount('materi', 0);
    }
}

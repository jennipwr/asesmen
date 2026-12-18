<?php

namespace Tests\Feature;

use App\Models\Pertemuan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminV2Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('x', 32))]);
        Schema::create('users', function (Blueprint $t) {
            $t->id('id_user');
            $t->string('nama');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role');
            $t->string('status_akun')->default('aktif');
            $t->timestamps();
        });
        Schema::create('pertemuan', function (Blueprint $t) {
            $t->id('id_pertemuan');
            $t->integer('nomor_pertemuan')->unique();
            $t->string('judul_pertemuan');
            $t->timestamps();
        });
        Schema::create('materi', function (Blueprint $t) {
            $t->id('id_materi');
            $t->foreignId('id_pertemuan');
            $t->string('judul_materi');
            $t->text('deskripsi')->nullable();
            $t->string('nama_file_asli');
            $t->string('path_file');
            $t->string('tipe_file');
            $t->string('status_pemrosesan')->default('belum_diproses');
            $t->string('status_materi')->default('draft');
            $t->text('pesan_error')->nullable();
            $t->timestamps();
        });
        Schema::create('log_nlp', function (Blueprint $t) {
            $t->id('id_log_nlp');
            $t->string('jenis_proses');
            $t->string('referensi_tipe');
            $t->integer('referensi_id');
            $t->string('status_request');
            $t->string('pesan_error')->nullable();
            $t->timestamps();
        });
    }

    public function test_v2_demo_style_login_needs_no_role_table_or_remember_token(): void
    {
        $user = User::factory()->admin()->create(['password' => 'contoh-password']);

        $this->post('/login', ['email' => $user->email, 'password' => 'contoh-password', 'remember' => true])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_profile_updates_only_the_signed_in_account_and_never_its_role(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->create(['password' => 'contoh-password']);

        $this->actingAs($mahasiswa)->patch(route('profile.update'), [
            'id_user' => $admin->getKey(), 'role' => 'admin', 'nama' => 'Nama Baru',
            'email' => $mahasiswa->email, 'password' => 'sandi-baruu', 'password_confirmation' => 'sandi-baruu',
            'current_password' => 'contoh-password',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Nama Baru', $mahasiswa->fresh()->nama);
        $this->assertSame('mahasiswa', $mahasiswa->fresh()->role);
        $this->assertSame($admin->nama, $admin->fresh()->nama);
        $this->assertTrue(Hash::check('sandi-baruu', $mahasiswa->fresh()->password));
        $this->get(route('laporan.index'))->assertForbidden();
    }

    public function test_unprocessed_and_failed_material_do_not_expose_bank_settings(): void
    {
        $pertemuan = Pertemuan::create(['nomor_pertemuan' => 2, 'judul_pertemuan' => 'Pemodelan Proses']);
        $materi = $pertemuan->materi()->create(['judul_materi' => 'Pengantar BPMN', 'nama_file_asli' => 'bpmn.pdf',
            'path_file' => 'materi/bpmn.pdf', 'tipe_file' => 'pdf']);
        Storage::fake('local')->put($materi->path_file, 'PDF fixture');
        Http::fake(['http://flask.test/extract' => Http::response(['status' => 'gagal'], 422)]);
        config(['nlp.base_url' => 'http://flask.test']);

        $this->actingAs(User::factory()->admin()->create())->get(route('materi.show', $materi))
            ->assertOk()->assertSee('Proses materi')->assertDontSee('Simpan Bank Soal')->assertDontSee('Hasil pemrosesan materi');
        $this->put(route('materi.bank', $materi), [])->assertStatus(409);
        $this->post(route('materi.proses', $materi))->assertSessionHasErrors('file');
        $this->assertSame('gagal', $materi->fresh()->status_pemrosesan);
        $this->assertDatabaseHas('log_nlp', ['referensi_id' => $materi->getKey(), 'status_request' => 'gagal']);
        $this->get(route('materi.show', $materi))->assertOk()->assertDontSee('Simpan Bank Soal');
    }
}

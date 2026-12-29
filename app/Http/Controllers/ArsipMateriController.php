<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\Pertemuan;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ArsipMateriController extends Controller
{
    public function __invoke(Request $request, Materi $materi)
    {
        $data = $request->validate(['aksi' => 'required|in:arsip,pulihkan']);

        try {
            DB::transaction(function () use ($materi, $data) {
                $pertemuan = Pertemuan::lockForUpdate()->findOrFail($materi->id_pertemuan);
                $materi = Materi::lockForUpdate()->findOrFail($materi->getKey());
                $tolak = function (string $pesan) {
                    throw ValidationException::withMessages(['arsip' => $pesan]);
                };

                if ($materi->status_pemrosesan === 'diproses'
                    || $materi->generasiBank()->where('status', 'diproses')->exists()
                    || DB::table('job_bank_nlp')->where('id_materi', $materi->getKey())
                        ->whereIn('status', ['baru', 'queued', 'processing', 'paused'])->exists()) {
                    $tolak('Materi masih memiliki proses NLP aktif atau dijeda.');
                }

                if ($pertemuan->percobaan()->where('status_percobaan', 'dikerjakan')->exists()
                    || $pertemuan->percobaan()->where('status_hasil', '!=', 'final')
                        ->where('status_percobaan', 'selesai')->exists()) {
                    $tolak('Pertemuan masih memiliki latihan aktif atau penilaian belum final.');
                }

                if ($data['aksi'] === 'arsip') {
                    $adaProgres = DB::table('progres_pertemuan')
                        ->where('id_pertemuan', $pertemuan->getKey())
                        ->exists();

                    if (! $pertemuan->percobaan()->exists() && ! $adaProgres) {
                        $tolak('Materi belum memiliki riwayat atau progres mahasiswa. Gunakan hapus permanen.');
                    }

                    if (! in_array($materi->status_materi, ['draft', 'published'], true)) {
                        $tolak('Materi sudah diarsipkan atau status tidak valid.');
                    }
                    if ($materi->status_materi === 'published' && $pertemuan->materi()
                        ->where('status_materi', 'published')->where('id_materi', '!=', $materi->getKey())->exists()) {
                        $tolak('Pertemuan memiliki beberapa materi terbit. Pengarsipan sebagian belum didukung.');
                    }
                    $materi->status_sebelum_arsip = $materi->status_materi;
                    $materi->status_materi = 'archived';
                    $materi->save();
                    if (! $pertemuan->materi()->where('status_materi', '!=', 'archived')->exists()) {
                        $pertemuan->update(['status_pertemuan' => 'archived']);
                    } elseif (! $pertemuan->materi()->where('status_materi', 'published')->exists()) {
                        $pertemuan->update(['status_pertemuan' => 'draft']);
                    }
                } else {
                    $asal = $materi->status_sebelum_arsip;
                    if ($materi->status_materi !== 'archived' || ! in_array($asal, ['draft', 'published'], true)) {
                        $tolak('Status sebelum arsip tidak diketahui. Materi tidak dapat dipulihkan otomatis.');
                    }
                    if ($asal === 'published' && $pertemuan->materi()->where('status_materi', 'published')->exists()) {
                        $tolak('Sudah ada materi terbit lain pada pertemuan ini.');
                    }
                    if (Pertemuan::where('nomor_pertemuan', $pertemuan->nomor_pertemuan)
                        ->where('status_pertemuan', '!=', 'archived')
                        ->where('id_pertemuan', '!=', $pertemuan->getKey())
                        ->exists()) {
                        $tolak('Nomor pertemuan sudah digunakan oleh pertemuan lain. Arsip tidak dapat dipulihkan.');
                    }

                    $materi->status_materi = $asal;
                    $materi->status_sebelum_arsip = null;
                    $materi->save();
                    if ($asal === 'published') {
                        $pertemuan->update(['status_pertemuan' => 'published']);
                    } elseif ($pertemuan->status_pertemuan === 'archived') {
                        $pertemuan->update(['status_pertemuan' => 'draft']);
                    }
                }
            }, 3);
        } catch (QueryException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062 && str_contains($e->getMessage(), 'uq_nomor_pertemuan_aktif')) {
                return back()->with('hapus_materi_error', 'Nomor pertemuan sudah digunakan. Arsip tidak dapat dipulihkan.');
            }

            throw $e;
        } catch (ValidationException $e) {
            return back()->with('hapus_materi_error', $e->errors()['arsip'][0]);
        }

        return back()->with('success', $data['aksi'] === 'arsip' ? 'Materi berhasil diarsipkan.' : 'Materi berhasil dipulihkan.');
    }
}

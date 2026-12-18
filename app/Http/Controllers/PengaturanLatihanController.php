<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use Illuminate\Http\Request;

class PengaturanLatihanController extends Controller
{
    public function __invoke(Request $request, Materi $materi)
    {
        abort_unless($materi->status_pemrosesan === 'berhasil', 409);

        $data = $request->validate([
            'kunci_pertemuan_berikutnya' => ['required', 'boolean'],
            'tampilkan_tinjauan_jawaban' => ['required', 'boolean'],
        ]);

        $materi->pertemuan->update($data);

        return redirect()
            ->route('materi.show', $materi)
            ->with('success', 'Pengaturan latihan berhasil disimpan.');
    }
}

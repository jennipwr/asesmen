<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->notifikasi();
        $belumDibaca = (clone $query)->whereNull('dibaca_pada')->count();
        $daftar = $query->orderByDesc('id_notifikasi')->cursorPaginate(30);

        return response()->json([
            'belum_dibaca' => $belumDibaca,
            'data' => $daftar->getCollection()->map(fn ($item) => [
                'id' => $item->id_notifikasi,
                'pesan' => $item->pesan,
                'dibaca' => $item->dibaca_pada !== null,
                'waktu' => $item->created_at?->format('d/m/Y H:i'),
            ]),
            'cursor' => $daftar->nextCursor()?->encode(),
        ]);
    }

    public function baca(Request $request, int $id): JsonResponse
    {
        $item = $request->user()->notifikasi()->findOrFail($id);

        if ($item->dibaca_pada === null) {
            $item->update(['dibaca_pada' => now()]);
        }

        return response()->json(['berhasil' => true]);
    }

    public function bacaSemua(Request $request): JsonResponse
    {
        $request->user()->notifikasi()->whereNull('dibaca_pada')->update([
            'dibaca_pada' => now(),
        ]);

        return response()->json(['berhasil' => true]);
    }
}

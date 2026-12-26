<?php

namespace App\Http\Controllers;

use App\Models\Materi;

class StatusBankLamaController extends Controller
{
    public function status(Materi $materi)
    {
        $proses = $materi->generasiBank()->firstOrFail();

        return response()->json([
            'status' => $proses->status,
            'persentase' => $proses->persentase(),
        ])->header('Cache-Control', 'no-store');
    }

}

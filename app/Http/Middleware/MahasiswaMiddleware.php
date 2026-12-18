<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class MahasiswaMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->role === 'mahasiswa' && $request->user()->status_akun === 'aktif', 403);

        return $next($request);
    }
}

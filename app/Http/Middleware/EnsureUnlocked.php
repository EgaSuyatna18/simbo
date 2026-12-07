<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('unlocked')) {
            return $next($request);
        }

        // Selain GET ditolak, agar fetch() tidak menganggap redirect sebagai berhasil
        abort_unless($request->isMethod('GET'), 401);

        return $request->is('/') ? response()->view('lock') : redirect('/');
    }
}

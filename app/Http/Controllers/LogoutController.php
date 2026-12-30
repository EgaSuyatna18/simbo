<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->session()->forget('unlocked');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

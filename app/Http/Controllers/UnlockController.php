<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UnlockController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $input = $request->validate(['password' => ['required', 'string', 'max:255']])['password'];
        $password = (string) config('gate.password');

        abort_unless(
            $password !== '' && hash_equals($this->normalize($password), $this->normalize($input)),
            401,
        );

        $request->session()->regenerate();
        $request->session()->put('unlocked', true);

        return response()->noContent();
    }

    /**
     * Password diketik sambil menahan Shift, sehingga "a" terbaca "A" dan "1" terbaca "!".
     * Keduanya dikembalikan ke tombol dasarnya (tata letak keyboard US).
     */
    private function normalize(string $value): string
    {
        return strtr(strtolower($value), '~!@#$%^&*()_+{}|:"<>?', "`1234567890-=[]\;',./");
    }
}

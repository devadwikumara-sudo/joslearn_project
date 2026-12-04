<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Auth\Pengguna;
use App\Services\PerbaruiKataSandi;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GantiPasswordController extends Controller
{
    public function show(): View
    {
        $user = Auth::user();

        if (! $user instanceof Pengguna || ! in_array($user->peran, ['admin', 'guru'], true)) {
            abort(403);
        }

        return view('login-guru-dan-admin.buat-kata-sandi-baru');
    }

    public function update(Request $request, PerbaruiKataSandi $perbaruiKataSandi): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = Auth::user();
        if (! $user instanceof Pengguna) {
            abort(403);
        }

        $perbaruiKataSandi->handle($user, $request, $request->string('password')->toString());
        $request->session()->regenerate();

        return $user->peran === 'admin'
            ? redirect()->route('admin.dashboard')->with('success', 'Kata sandi berhasil diubah.')
            : redirect()->route('guru.beranda')->with('success', 'Kata sandi berhasil diubah.');
    }
}

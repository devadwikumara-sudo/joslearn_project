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
    public function show(): View|RedirectResponse
    {
        $user = Auth::user();

        if (! $user instanceof Pengguna || ! in_array($user->peran, ['admin', 'guru'], true)) {
            abort(403);
        }

        if ($user->peran === 'guru' && ! $user->wajib_ganti_password) {
            return redirect()->route('guru.setting');
        }

        return view('login-guru-dan-admin.buat-kata-sandi-baru', [
            'isForcedTeacherPasswordChange' => $user->peran === 'guru' && $user->wajib_ganti_password,
        ]);
    }

    public function update(Request $request, PerbaruiKataSandi $perbaruiKataSandi): RedirectResponse
    {
        $user = Auth::user();
        if (! $user instanceof Pengguna) {
            abort(403);
        }

        $isForcedTeacherPasswordChange = $user->peran === 'guru' && $user->wajib_ganti_password;
        $rules = [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
        $messages = [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ];

        if (! $isForcedTeacherPasswordChange) {
            $rules['current_password'] = ['required', 'string'];
        }

        $request->validate($rules, $messages);

        $perbaruiKataSandi->handle($user, $request, $request->string('password')->toString());
        $request->session()->regenerate();

        return $user->peran === 'admin'
            ? redirect()->route('admin.dashboard')->with('success', 'Kata sandi berhasil diubah.')
            : redirect()->route('guru.beranda')->with('success', 'Kata sandi berhasil diubah.');
    }
}

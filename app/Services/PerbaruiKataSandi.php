<?php

namespace App\Services;

use App\Models\Admin\CatatanAktivitas;
use App\Models\Auth\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PerbaruiKataSandi
{
    public function handle(Pengguna $pengguna, Request $request, string $kataSandiBaru): void
    {
        $isForcedTeacherPasswordChange = $pengguna->peran === 'guru' && $pengguna->wajib_ganti_password;

        if (! $isForcedTeacherPasswordChange && ! Hash::check($request->input('current_password'), $pengguna->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        if (Hash::check($kataSandiBaru, $pengguna->password)) {
            throw ValidationException::withMessages([
                'password' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            ]);
        }

        DB::transaction(function () use ($pengguna, $request, $kataSandiBaru): void {
            $pengguna->password = Hash::make($kataSandiBaru);
            $pengguna->wajib_ganti_password = false;
            $pengguna->setRememberToken(Str::random(60));
            $pengguna->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $pengguna->getAuthIdentifier())
                    ->where('id', '!=', $request->session()->getId())
                    ->delete();
            }

            CatatanAktivitas::create([
                'pengguna_id' => $pengguna->id,
                'peran' => $pengguna->peran,
                'aksi' => 'ubah_password',
                'keterangan' => 'Mengubah kata sandi melalui sesi login.',
                'objek_tipe' => 'akun',
                'objek_id' => $pengguna->id,
                'alamat_ip' => $request->ip(),
            ]);
        });
    }
}

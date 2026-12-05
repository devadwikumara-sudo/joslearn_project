<?php

namespace App\Services;

use App\Models\Auth\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BuatSandiSementara
{
    public function buat(Pengguna $pengguna, int $panjang = 16): string
    {
        $sandiSementara = Str::random($panjang);

        $this->simpan($pengguna, $sandiSementara, true);

        return $sandiSementara;
    }

    public function simpan(Pengguna $pengguna, string $sandi, bool $wajibGantiPassword): void
    {
        DB::transaction(function () use ($pengguna, $sandi, $wajibGantiPassword): void {
            $akun = Pengguna::query()->lockForUpdate()->findOrFail($pengguna->id);
            $akun->forceFill([
                'password' => Hash::make($sandi),
                'wajib_ganti_password' => $wajibGantiPassword,
                'remember_token' => Str::random(60),
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))
                    ->where('user_id', $akun->id)
                    ->delete();
            }
        });
    }
}

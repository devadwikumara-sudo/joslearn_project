<?php

namespace App\Services;

use App\Models\Auth\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class BuatSandiSementara
{
    public function buat(Pengguna $pengguna, int $panjang = 16): string
    {
        $sandiSementara = $this->acak($panjang);

        $this->simpan($pengguna, $sandiSementara, true);

        return $sandiSementara;
    }

    public function acak(int $panjang = 12): string
    {
        if ($panjang < 1) {
            throw new InvalidArgumentException('Panjang sandi sementara minimal 1 karakter.');
        }

        $alfabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $indeksTerakhir = strlen($alfabet) - 1;
        $sandi = '';

        for ($indeks = 0; $indeks < $panjang; $indeks++) {
            $sandi .= $alfabet[random_int(0, $indeksTerakhir)];
        }

        return $sandi;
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

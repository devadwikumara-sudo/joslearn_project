<?php

namespace App\Console\Commands;

use App\Models\Admin\CatatanAktivitas;
use App\Models\Auth\Pengguna;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

#[Signature('josbook:reset-sandi-admin {username}')]
#[Description('Buat sandi sementara untuk akun administrator')]
class ResetSandiAdmin extends Command
{
    public function handle(): int
    {
        $username = $this->argument('username');
        $pengguna = Pengguna::query()
            ->where('username', $username)
            ->where('peran', 'admin')
            ->first();

        if (! $pengguna) {
            $this->error('Akun administrator dengan username tersebut tidak ditemukan.');

            return self::FAILURE;
        }

        $kataSandiSementara = Str::random(24);

        DB::transaction(function () use ($pengguna, $kataSandiSementara): void {
            $pengguna->password = Hash::make($kataSandiSementara);
            $pengguna->wajib_ganti_password = true;
            $pengguna->setRememberToken(Str::random(60));
            $pengguna->save();

            CatatanAktivitas::create([
                'pengguna_id' => $pengguna->id,
                'peran' => 'admin',
                'aksi' => 'reset_sandi_admin_cli',
                'keterangan' => 'Membuat sandi sementara admin melalui command CLI; wajib mengganti sandi saat login.',
                'objek_tipe' => 'akun',
                'objek_id' => $pengguna->id,
                'alamat_ip' => null,
            ]);
        });

        $this->line("Username: {$pengguna->username}");
        $this->line("Sandi sementara (tampilkan sekali): {$kataSandiSementara}");

        return self::SUCCESS;
    }
}

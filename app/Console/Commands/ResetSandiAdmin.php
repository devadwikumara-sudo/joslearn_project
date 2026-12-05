<?php

namespace App\Console\Commands;

use App\Models\Admin\CatatanAktivitas;
use App\Models\Auth\Pengguna;
use App\Services\BuatSandiSementara;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('josbook:reset-sandi-admin {username}')]
#[Description('Buat sandi sementara untuk akun administrator')]
class ResetSandiAdmin extends Command
{
    public function handle(BuatSandiSementara $buatSandiSementara): int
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

        $kataSandiSementara = DB::transaction(function () use ($pengguna, $buatSandiSementara): string {
            $kataSandiSementara = $buatSandiSementara->buat($pengguna, 24);

            CatatanAktivitas::create([
                'pengguna_id' => $pengguna->id,
                'peran' => 'admin',
                'aksi' => 'reset_sandi_admin_cli',
                'keterangan' => 'Membuat sandi sementara admin melalui command CLI; wajib mengganti sandi saat login.',
                'objek_tipe' => 'akun',
                'objek_id' => $pengguna->id,
                'alamat_ip' => null,
            ]);

            return $kataSandiSementara;
        });

        $this->line("Username: {$pengguna->username}");
        $this->line("Sandi sementara (tampilkan sekali): {$kataSandiSementara}");

        return self::SUCCESS;
    }
}

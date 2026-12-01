<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = $this->supportedDriver();
        if ($driver === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE `siswa_riwayat_kelas` MODIFY `status` ENUM('Aktif','Pindah keluar','Keluar','Lulus','Meninggal dunia') NOT NULL DEFAULT 'Aktif' COMMENT 'status siswa pada tahun ajaran ini'");
    }

    public function down(): void
    {
        $driver = $this->supportedDriver();

        DB::table('siswa_riwayat_kelas')
            ->where('status', 'Meninggal dunia')
            ->update(['status' => 'Keluar']);

        if ($driver === 'sqlite') {
            return;
        }

        DB::statement("ALTER TABLE `siswa_riwayat_kelas` MODIFY `status` ENUM('Aktif','Pindah keluar','Keluar','Lulus') NOT NULL DEFAULT 'Aktif' COMMENT 'status siswa pada tahun ajaran ini'");
    }

    private function supportedDriver(): string
    {
        $driver = DB::connection()->getDriverName();

        if (! in_array($driver, ['mysql', 'sqlite'], true)) {
            throw new RuntimeException('Migrasi status siswa hanya didukung pada MySQL dan SQLite.');
        }

        return $driver;
    }
};

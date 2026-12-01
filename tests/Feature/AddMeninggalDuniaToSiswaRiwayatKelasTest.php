<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AddMeninggalDuniaToSiswaRiwayatKelasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('siswa_riwayat_kelas');
        Schema::create('siswa_riwayat_kelas', function (Blueprint $table): void {
            $table->id();
            $table->string('status')->default('Aktif');
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('siswa_riwayat_kelas');

        parent::tearDown();
    }

    public function test_migration_accepts_deceased_status_and_rollback_converts_existing_rows(): void
    {
        $migration = require database_path('migrations/2026_12_01_150355_add_meninggal_dunia_to_siswa_riwayat_kelas.php');

        $migration->up();
        DB::table('siswa_riwayat_kelas')->insert(['status' => 'Meninggal dunia']);

        $this->assertDatabaseHas('siswa_riwayat_kelas', ['status' => 'Meninggal dunia']);

        $migration->down();

        $this->assertDatabaseHas('siswa_riwayat_kelas', ['status' => 'Keluar']);
        $this->assertDatabaseMissing('siswa_riwayat_kelas', ['status' => 'Meninggal dunia']);
    }
}

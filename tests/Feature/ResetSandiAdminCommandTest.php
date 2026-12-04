<?php

namespace Tests\Feature;

use App\Models\Auth\Pengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ResetSandiAdminCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('catatan_aktivitas');
        Schema::dropIfExists('akun_pengguna');
        Schema::create('akun_pengguna', function (Blueprint $table): void {
            $table->id();
            $table->string('peran');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('password');
            $table->boolean('aktif')->default(false);
            $table->boolean('wajib_ganti_password')->default(false);
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        Schema::create('catatan_aktivitas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pengguna_id')->nullable();
            $table->string('peran', 10)->nullable();
            $table->string('aksi', 60);
            $table->string('keterangan', 500)->nullable();
            $table->string('objek_tipe', 40)->nullable();
            $table->unsignedBigInteger('objek_id')->nullable();
            $table->string('alamat_ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_admin_password_reset_prints_a_temporary_password_and_logs_the_change(): void
    {
        $admin = Pengguna::query()->create([
            'peran' => 'admin',
            'username' => 'admin-uji',
            'email' => 'admin@example.test',
            'password' => 'PasswordLama123',
            'aktif' => true,
            'remember_token' => 'remember-token-lama',
        ]);

        $exitCode = Artisan::call('josbook:reset-sandi-admin', ['username' => 'admin-uji']);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertSame(
            1,
            preg_match('/Sandi sementara \(tampilkan sekali\): ([A-Za-z0-9]+)/', $output, $matches)
        );

        $admin->refresh();
        $this->assertTrue(Hash::check($matches[1], $admin->password));
        $this->assertTrue($admin->wajib_ganti_password);
        $this->assertNotSame('remember-token-lama', $admin->getRememberToken());
        $this->assertDatabaseHas('catatan_aktivitas', [
            'pengguna_id' => $admin->id,
            'aksi' => 'reset_sandi_admin_cli',
            'objek_id' => $admin->id,
        ]);
    }

    public function test_admin_password_reset_rejects_unknown_or_non_admin_accounts(): void
    {
        Pengguna::query()->create([
            'peran' => 'guru',
            'username' => 'guru-uji',
            'email' => 'guru@example.test',
            'password' => 'PasswordLama123',
            'aktif' => true,
        ]);

        $exitCode = Artisan::call('josbook:reset-sandi-admin', ['username' => 'guru-uji']);

        $this->assertSame(1, $exitCode);
        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }
}

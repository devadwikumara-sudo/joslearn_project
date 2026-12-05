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

    public function test_admin_password_reset_closes_all_database_sessions_for_the_target(): void
    {
        config(['session.driver' => 'database', 'session.table' => 'sessions']);
        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
        $admin = Pengguna::query()->create([
            'peran' => 'admin',
            'username' => 'admin-uji',
            'email' => 'admin@example.test',
            'password' => 'PasswordLama123',
            'aktif' => true,
        ]);
        $adminLain = Pengguna::query()->create([
            'peran' => 'admin',
            'username' => 'admin-lain',
            'email' => 'admin-lain@example.test',
            'password' => 'PasswordLama123',
            'aktif' => true,
        ]);
        foreach ([
            ['id' => 'target-session-1', 'user_id' => $admin->id],
            ['id' => 'target-session-2', 'user_id' => $admin->id],
            ['id' => 'other-session', 'user_id' => $adminLain->id],
        ] as $session) {
            DB::table('sessions')->insert($session + [
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);
        }

        $exitCode = Artisan::call('josbook:reset-sandi-admin', ['username' => 'admin-uji']);

        $this->assertSame(0, $exitCode);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $admin->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => 'other-session', 'user_id' => $adminLain->id]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Auth\Pengguna;
use App\Models\Guru\GuruBiodata;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WebAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('sessions');
        Schema::dropIfExists('catatan_aktivitas');
        Schema::dropIfExists('akun_pengguna');
        Schema::dropIfExists('guru_biodata');
        Schema::create('guru_biodata', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('nip')->nullable()->unique();
            $table->string('email')->nullable();
            $table->string('status_kepegawaian')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('akun_pengguna', function (Blueprint $table): void {
            $table->id();
            $table->string('peran');
            $table->string('username')->unique();
            $table->string('nama')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('aktif')->default(false);
            $table->unsignedBigInteger('guru_id')->nullable();
            $table->unsignedBigInteger('siswa_id')->nullable();
            $table->boolean('wajib_ganti_password')->default(false);
            $table->timestamp('email_diverifikasi_at')->nullable();
            $table->timestamp('terakhir_login_at')->nullable();
            $table->rememberToken();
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

    public function test_admin_registration_activates_the_account_and_logs_it(): void
    {
        config(['auth.admin_registration_code' => 'dummy-admin-code']);
        Mail::shouldReceive('raw')->never();

        $this->post(route('daftar.post'), [
            'nama' => 'Admin Contoh',
            'email' => 'admin@example.test',
            'identitas' => 'admin-test',
            'peran' => 'admin',
            'admin_registration_code' => 'dummy-admin-code',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('login'));

        $pengguna = Pengguna::where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($pengguna->aktif);
        $this->assertSame('daftar_admin_mandiri', DB::table('catatan_aktivitas')->value('aksi'));
    }

    public function test_admin_registration_is_rejected_without_the_secret_code(): void
    {
        config(['auth.admin_registration_code' => 'dummy-admin-code']);

        $this->from(route('daftar'))->post(route('daftar.post'), [
            'nama' => 'Admin Contoh',
            'email' => 'admin-no-code@example.test',
            'identitas' => 'admin-no-code',
            'peran' => 'admin',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])
            ->assertRedirect(route('daftar'))
            ->assertSessionHasErrors([
                'admin_registration_code' => 'Kode pendaftaran administrator tidak valid.',
            ]);

        $this->assertDatabaseMissing('akun_pengguna', ['username' => 'admin-no-code']);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'kode_pendaftaran_admin_salah',
            'alamat_ip' => '127.0.0.1',
        ]);
    }

    public function test_admin_registration_code_is_limited_to_three_attempts_per_minute_per_ip(): void
    {
        config(['auth.admin_registration_code' => 'dummy-admin-code']);
        Mail::shouldReceive('raw')->never();

        $input = [
            'nama' => 'Admin Contoh',
            'email' => 'admin-rate@example.test',
            'identitas' => 'admin-rate',
            'peran' => 'admin',
            'admin_registration_code' => 'kode-salah',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ];

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->from(route('daftar'))->post(route('daftar.post'), $input)
                ->assertRedirect(route('daftar'));
        }

        $this->post(route('daftar.post'), $input)->assertTooManyRequests();

        $this->assertSame(3, DB::table('catatan_aktivitas')
            ->where('aksi', 'kode_pendaftaran_admin_salah')
            ->count());
        $this->assertDatabaseMissing('akun_pengguna', ['username' => 'admin-rate']);
    }

    public function test_locked_web_login_displays_a_distinct_message_and_retry_delay(): void
    {
        $pengguna = $this->buatAkunReset();

        for ($percobaan = 1; $percobaan <= 5; $percobaan++) {
            $this->from(route('login'))->post(route('login.post'), [
                'username' => $pengguna->username,
                'password' => 'password-salah',
            ])
                ->assertRedirect(route('login'))
                ->assertSessionHasErrors([
                    'username' => 'Username, NIP, email, atau kata sandi salah.',
                ]);
        }

        $response = $this->from(route('login'))->post(route('login.post'), [
            'username' => $pengguna->username,
            'password' => 'PasswordLama123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertMatchesRegularExpression(
            '/^Terlalu banyak percobaan masuk\. Coba lagi dalam \d+ detik\.$/',
            $response->getSession()->get('errors')->getBag('default')->first('username')
        );
        $this->assertGuest();
    }

    public function test_web_login_accepts_username_and_email_but_not_name(): void
    {
        $pengguna = $this->buatAkunReset();
        $pengguna->nama = 'Admin Uji';
        $pengguna->save();

        foreach ([$pengguna->username, $pengguna->email] as $identitas) {
            $this->post(route('login.post'), [
                'username' => $identitas,
                'password' => 'PasswordLama123',
            ])->assertRedirect(route('admin.dashboard'));

            $this->post(route('logout'))->assertRedirect(route('login'));
        }

        $this->from(route('login'))->post(route('login.post'), [
            'username' => $pengguna->nama,
            'password' => 'PasswordLama123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'Username, NIP, email, atau kata sandi salah.',
            ]);

        $this->assertGuest();
    }

    public function test_inactive_admin_is_rejected_from_admin_routes(): void
    {
        $pengguna = $this->buatAkunReset();
        $pengguna->aktif = false;
        $pengguna->save();

        $this->actingAs($pengguna)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'Akun Anda tidak aktif. Hubungi administrator.',
            ]);
    }

    public function test_admin_who_must_change_password_is_redirected_from_admin_routes(): void
    {
        $pengguna = $this->buatAkunReset();
        $pengguna->wajib_ganti_password = true;
        $pengguna->save();

        $this->actingAs($pengguna)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('ganti-password'));
    }

    public function test_teacher_registration_links_existing_biodata_and_waits_for_admin_activation(): void
    {
        $guru = $this->buatBiodataGuru('1987654321', 'Guru Terdaftar', 'guru@example.test');
        Mail::shouldReceive('raw')->never();

        $this->post(route('daftar.post'), [
            'nama' => 'Nama dari Form',
            'email' => ' GURU@EXAMPLE.TEST ',
            'identitas' => $guru->nip,
            'peran' => 'guru',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Pendaftaran berhasil. Menunggu persetujuan admin.');

        $akun = Pengguna::where('username', $guru->nip)->firstOrFail();
        $this->assertSame($guru->id, $akun->guru_id);
        $this->assertSame('Nama dari Form', $akun->nama);
        $this->assertSame($guru->nip, $akun->username);
        $this->assertFalse($akun->aktif);
        $this->assertSame(1, GuruBiodata::count());
        $this->assertSame('Guru Terdaftar', $guru->fresh()->nama);

        $this->from(route('login'))->post(route('login.post'), [
            'username' => $guru->nip,
            'password' => 'Password123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator sekolah.',
            ]);
        $this->assertGuest();
    }

    public function test_teacher_registration_rejects_an_email_different_from_official_biodata(): void
    {
        $guru = $this->buatBiodataGuru('1987654321', 'Guru Terdaftar', 'guru@example.test');
        Mail::shouldReceive('raw')->never();

        $this->from(route('daftar'))->post(route('daftar.post'), [
            'nama' => 'Guru Terdaftar',
            'email' => 'attacker@example.test',
            'identitas' => $guru->nip,
            'peran' => 'guru',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])
            ->assertRedirect(route('daftar'))
            ->assertSessionHasErrors([
                'identitas' => 'Data tidak ditemukan atau belum dapat didaftarkan. Hubungi admin sekolah.',
            ]);

        $this->assertDatabaseMissing('akun_pengguna', ['username' => $guru->nip]);
    }

    public function test_teacher_registration_rejects_biodata_without_an_official_email(): void
    {
        $guru = $this->buatBiodataGuru('1987654321', 'Guru Tanpa Email');
        Mail::shouldReceive('raw')->never();

        $this->from(route('daftar'))->post(route('daftar.post'), [
            'nama' => 'Guru Tanpa Email',
            'email' => 'guru-baru@example.test',
            'identitas' => $guru->nip,
            'peran' => 'guru',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])
            ->assertRedirect(route('daftar'))
            ->assertSessionHasErrors([
                'identitas' => 'Data tidak ditemukan atau belum dapat didaftarkan. Hubungi admin sekolah.',
            ]);

        $this->assertDatabaseHas('guru_biodata', [
            'id' => $guru->id,
            'email' => null,
        ]);
        $this->assertDatabaseMissing('akun_pengguna', ['username' => $guru->nip]);
    }

    public function test_teacher_registration_rejects_a_nip_without_registered_biodata(): void
    {
        Mail::shouldReceive('raw')->never();

        $this->from(route('daftar'))->post(route('daftar.post'), [
            'nama' => 'Guru Baru',
            'email' => 'guru-baru@example.test',
            'identitas' => '1112223334',
            'peran' => 'guru',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])
            ->assertRedirect(route('daftar'))
            ->assertSessionHasErrors([
                'identitas' => 'Data tidak ditemukan atau belum dapat didaftarkan. Hubungi admin sekolah.',
            ]);

        $this->assertSame(0, GuruBiodata::count());
        $this->assertDatabaseMissing('akun_pengguna', ['username' => '1112223334']);
    }

    public function test_admin_can_disable_a_teacher_account_and_prevent_login(): void
    {
        Mail::shouldReceive('raw')->never();
        $admin = $this->buatAkunReset();
        $guru = $this->buatBiodataGuru('1987654321', 'Guru Terdaftar', 'guru@example.test');
        $akunGuru = Pengguna::create([
            'peran' => 'guru',
            'username' => $guru->nip,
            'email' => $guru->email,
            'password' => Hash::make('PasswordGuru123'),
            'aktif' => true,
            'guru_id' => $guru->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.setting.akun.profil', $akunGuru->id), [
                'nama' => 'Guru Terdaftar',
                'email' => 'guru@example.test',
                'aktif' => '0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('akun_pengguna', [
            'id' => $akunGuru->id,
            'aktif' => false,
        ]);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'ubah_profil_akun',
            'keterangan' => 'Memperbarui profil akun 1987654321. Username: 1987654321 → 1987654321. Email: gu****@example.test → gu****@example.test. Status akun guru menjadi nonaktif.',
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->from(route('login'))->post(route('login.post'), [
            'username' => $guru->nip,
            'password' => 'PasswordGuru123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator sekolah.',
            ]);
        $this->assertGuest();
    }

    public function test_teacher_registration_rejects_a_nip_that_already_has_an_account(): void
    {
        $guru = $this->buatBiodataGuru('1987654321', 'Guru Terdaftar');
        Pengguna::create([
            'peran' => 'guru',
            'username' => $guru->nip,
            'email' => 'guru-lama@example.test',
            'password' => Hash::make('PasswordLama123'),
            'aktif' => true,
            'guru_id' => $guru->id,
        ]);

        $this->from(route('daftar'))->post(route('daftar.post'), [
            'nama' => 'Guru Terdaftar',
            'email' => 'guru-baru@example.test',
            'identitas' => $guru->nip,
            'peran' => 'guru',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])
            ->assertRedirect(route('daftar'))
            ->assertSessionHasErrors([
                'identitas' => 'NIP ini sudah memiliki akun.',
            ]);

        $this->assertSame(1, Pengguna::count());
        $this->assertSame(1, GuruBiodata::count());
    }

    public function test_admin_can_create_a_teacher_account_with_one_time_temporary_password(): void
    {
        $admin = $this->buatAkunReset();
        $guru = $this->buatBiodataGuru('1987654321', 'Guru Contoh', 'guru@example.test');

        $response = $this->actingAs($admin)
            ->post(route('admin.data-guru.buat-akun', $guru->id))
            ->assertRedirect(route('admin.guru-master', ['tab' => 'guru']))
            ->assertSessionHas('sandi_sementara');

        $akun = Pengguna::where('guru_id', $guru->id)->firstOrFail();
        $this->assertSame('guru', $akun->peran);
        $this->assertSame($guru->nip, $akun->username);
        $this->assertTrue($akun->aktif);
        $this->assertTrue($akun->wajib_ganti_password);
        $this->assertSame('buat_akun_guru', DB::table('catatan_aktivitas')->value('aksi'));
        $response->assertSessionHas('sandi_sementara', function (array $kredensial) use ($akun): bool {
            return $kredensial['username'] === $akun->username
                && Hash::check($kredensial['password'], $akun->password);
        });
    }

    public function test_admin_can_reset_teacher_password_and_requires_password_change(): void
    {
        $admin = $this->buatAkunReset();
        $guru = $this->buatBiodataGuru('1987654321', 'Guru Contoh', 'guru@example.test');
        $akun = Pengguna::create([
            'peran' => 'guru',
            'username' => $guru->nip,
            'email' => $guru->email,
            'password' => Hash::make('PasswordLama123'),
            'aktif' => true,
            'guru_id' => $guru->id,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.data-guru.reset-sandi', $guru->id))
            ->assertRedirect(route('admin.guru-master', ['tab' => 'guru']))
            ->assertSessionHas('sandi_sementara');

        $akun->refresh();
        $this->assertTrue($akun->wajib_ganti_password);
        $this->assertFalse(Hash::check('PasswordLama123', $akun->password));
        $this->assertSame('reset_sandi_guru', DB::table('catatan_aktivitas')->value('aksi'));
        $response->assertSessionHas('sandi_sementara', function (array $kredensial) use ($akun): bool {
            return $kredensial['username'] === $akun->username
                && Hash::check($kredensial['password'], $akun->password);
        });
    }

    public function test_teacher_cannot_create_or_reset_teacher_accounts(): void
    {
        $biodataAktif = $this->buatBiodataGuru('1987654321', 'Guru Aktif', 'guru-aktif@example.test');
        $guruAktif = Pengguna::create([
            'peran' => 'guru',
            'username' => $biodataAktif->nip,
            'email' => $biodataAktif->email,
            'password' => Hash::make('PasswordGuru123'),
            'aktif' => true,
            'guru_id' => $biodataAktif->id,
        ]);
        $biodataTarget = $this->buatBiodataGuru('1987654322', 'Guru Target', 'guru-target@example.test');
        $akunTarget = Pengguna::create([
            'peran' => 'guru',
            'username' => $biodataTarget->nip,
            'email' => $biodataTarget->email,
            'password' => Hash::make('PasswordLama123'),
            'aktif' => true,
            'guru_id' => $biodataTarget->id,
        ]);
        $biodataTanpaAkun = $this->buatBiodataGuru('1987654323', 'Guru Belum Punya Akun');

        $this->actingAs($guruAktif)
            ->post(route('admin.data-guru.buat-akun', $biodataTanpaAkun->id))
            ->assertForbidden();

        $this->post(route('admin.data-guru.reset-sandi', $biodataTarget->id))
            ->assertForbidden();

        $this->assertFalse($akunTarget->fresh()->wajib_ganti_password);
        $this->assertSame(2, Pengguna::count());
        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_verification_endpoints_are_removed(): void
    {
        $this->get('/verifikasi-akun')->assertNotFound();
        $this->post('/verifikasi-akun', ['kode' => '123456'])->assertNotFound();
        $this->post('/verifikasi-akun/kirim-ulang')->assertNotFound();
    }

    public function test_reset_password_page_does_not_request_or_disclose_account_identity(): void
    {
        $this->get(route('reset-sandi'))
            ->assertOk()
            ->assertSee('Hubungi admin sekolah untuk reset kata sandi.')
            ->assertDontSee('name="email"', false);
    }

    public function test_password_change_is_rejected_without_an_authenticated_user(): void
    {
        $this->get(route('ganti-password'))->assertRedirect(route('login'));
        $this->post(route('ganti-password.update'), [
            'current_password' => 'PasswordLama123',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertRedirect(route('login'));

        $this->assertSame(0, Pengguna::count());
    }

    public function test_password_change_page_submits_logout_to_return_to_login(): void
    {
        $this->actingAs($this->buatAkunReset())
            ->get(route('ganti-password'))
            ->assertOk()
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('Kembali ke Login');
    }

    public function test_password_change_rejects_reusing_the_current_password(): void
    {
        $pengguna = $this->buatAkunReset();
        $passwordLama = $pengguna->password;
        $rememberTokenLama = $pengguna->getRememberToken();

        $this->actingAs($pengguna)
            ->from(route('ganti-password'))
            ->post(route('ganti-password.update'), [
                'current_password' => 'PasswordLama123',
                'password' => 'PasswordLama123',
                'password_confirmation' => 'PasswordLama123',
            ])
            ->assertRedirect(route('ganti-password'))
            ->assertSessionHasErrors([
                'password' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            ]);

        $this->assertSame($passwordLama, $pengguna->fresh()->password);
        $this->assertSame($rememberTokenLama, $pengguna->fresh()->getRememberToken());
        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_password_change_updates_credentials_rotates_session_and_closes_other_database_sessions(): void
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

        $pengguna = $this->buatAkunReset();
        $pengguna->forceFill([
            'wajib_ganti_password' => true,
            'remember_token' => 'remember-token-lama',
        ])->save();
        $akunLain = Pengguna::create([
            'peran' => 'admin',
            'username' => 'admin-lain',
            'email' => 'admin-lain@example.test',
            'password' => Hash::make('PasswordLama123'),
            'aktif' => true,
        ]);
        foreach ([
            ['id' => 'sesi-lama-1', 'user_id' => $pengguna->id],
            ['id' => 'sesi-lama-2', 'user_id' => $pengguna->id],
            ['id' => 'sesi-akun-lain', 'user_id' => $akunLain->id],
        ] as $sesi) {
            DB::table('sessions')->insert($sesi + [
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);
        }

        $this->actingAs($pengguna)
            ->get(route('ganti-password'))
            ->assertOk();
        $sessionIdLama = $this->app['session.store']->getId();

        $response = $this->post(route('ganti-password.update'), [
            'current_password' => 'PasswordLama123',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertRedirect(route('admin.dashboard'));

        $pengguna->refresh();
        $this->assertTrue(Hash::check('PasswordBaru123', $pengguna->password));
        $this->assertFalse($pengguna->wajib_ganti_password);
        $this->assertNotSame('remember-token-lama', $pengguna->getRememberToken());
        $this->assertNotSame($sessionIdLama, $response->getSession()->getId());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $pengguna->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => 'sesi-akun-lain', 'user_id' => $akunLain->id]);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'ubah_password',
            'objek_id' => $pengguna->id,
        ]);
        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_legacy_password_routes_redirect_to_the_session_password_flow(): void
    {
        $this->actingAs($this->buatAkunReset())
            ->get(route('buat-kata-sandi-baru'))
            ->assertRedirect(route('ganti-password'));

        $this->get(route('selesai-kata-sandi'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_inactive_account_cannot_create_a_login_session(): void
    {
        $pengguna = $this->buatAkunReset();
        $pengguna->forceFill(['aktif' => false])->save();

        $this->from(route('login'))->post(route('login.post'), [
            'username' => $pengguna->username,
            'password' => 'PasswordLama123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'username' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator sekolah.',
            ]);

        $this->assertGuest();
    }

    public function test_web_login_is_limited_to_twenty_attempts_per_ip_per_minute(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.41']);

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $this->post(route('login.post'), [
                'username' => 'unknown-'.$attempt,
                'password' => 'password-salah',
            ]);
        }

        $response = $this->from(route('login'))->post(route('login.post'), [
            'username' => 'unknown-21',
            'password' => 'password-salah',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertMatchesRegularExpression(
            '/^Terlalu banyak percobaan masuk\. Coba lagi dalam \d+ detik\.$/',
            $response->getSession()->get('errors')->getBag('default')->first('username')
        );
        $this->assertGuest();
    }

    private function buatAkunReset(): Pengguna
    {
        return Pengguna::create([
            'peran' => 'admin',
            'username' => 'admin-reset',
            'email' => 'reset@example.test',
            'password' => Hash::make('PasswordLama123'),
            'aktif' => true,
        ]);
    }

    private function buatBiodataGuru(string $nip, string $nama, ?string $email = null): GuruBiodata
    {
        return GuruBiodata::create([
            'nama' => $nama,
            'nip' => $nip,
            'email' => $email,
            'status_kepegawaian' => 'Guru',
        ]);
    }
}

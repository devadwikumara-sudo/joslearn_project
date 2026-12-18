<?php

namespace Tests\Feature;

use App\Models\Admin\CatatanCadangan;
use App\Models\Auth\Pengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SettingWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();
    }

    public function test_saving_settings_sets_one_active_year_and_saves_school_identity_semester_and_kktp(): void
    {
        DB::table('sekolah_tahun_ajaran')->insert([
            ['id' => 1, 'nama' => '2024/2025', 'sedang_berjalan' => true],
            ['id' => 2, 'nama' => '2025/2026', 'sedang_berjalan' => false],
        ]);

        $response = $this->actingAs($this->user('admin', 1))->put(route('admin.setting.update'), [
            'nama' => 'SMA Contoh Negeri',
            'npsn' => '12345678',
            'alamat' => 'Jalan Pendidikan No. 10',
            'desa' => 'Desa Contoh',
            'kecamatan' => 'Kecamatan Contoh',
            'kabupaten' => 'Kabupaten Contoh',
            'provinsi' => 'Jawa Timur',
            'nama_kepala_sekolah' => 'Kepala Sekolah Uji',
            'nip_kepala_sekolah' => '198001012010011001',
            'tahun_ajaran_aktif_id' => 2,
            'semester_berjalan' => 'Genap',
            'kktp' => '78.5',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sekolah_tahun_ajaran', [
            'id' => 1,
            'sedang_berjalan' => false,
        ]);
        $this->assertDatabaseHas('sekolah_tahun_ajaran', [
            'id' => 2,
            'sedang_berjalan' => true,
        ]);
        $this->assertSame(
            1,
            DB::table('sekolah_tahun_ajaran')->where('sedang_berjalan', true)->count()
        );
        $this->assertDatabaseHas('sekolah_identitas', [
            'nama' => 'SMA Contoh Negeri',
            'npsn' => '12345678',
            'alamat' => 'Jalan Pendidikan No. 10',
            'desa' => 'Desa Contoh',
            'kecamatan' => 'Kecamatan Contoh',
            'kabupaten' => 'Kabupaten Contoh',
            'provinsi' => 'Jawa Timur',
            'nama_kepala_sekolah' => 'Kepala Sekolah Uji',
            'nip_kepala_sekolah' => '198001012010011001',
        ]);
        $this->assertDatabaseHas('sekolah_pengaturan', [
            'kunci' => 'semester_berjalan',
            'isi' => 'Genap',
        ]);
        $this->assertDatabaseHas('sekolah_pengaturan', [
            'kunci' => 'kktp',
            'isi' => '78.5',
        ]);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'update_setting',
            'objek_tipe' => 'setting',
        ]);
    }

    #[DataProvider('settingTabs')]
    public function test_admin_setting_renders_only_the_requested_tab(string $tab, string $visibleMarker, string $hiddenMarker): void
    {
        $response = $this->actingAs($this->user('admin', 1))
            ->get(route('admin.setting', ['tab' => $tab]));

        $response->assertOk()
            ->assertViewHas('tab', $tab)
            ->assertSee($visibleMarker, false)
            ->assertDontSee($hiddenMarker, false);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function settingTabs(): array
    {
        return [
            'profil' => ['profil', 'name="nama_kepala_sekolah"', 'name="semester_berjalan"'],
            'tahun ajaran' => ['tahun-ajaran', 'name="semester_berjalan"', 'name="nama_kepala_sekolah"'],
            'cadangan' => ['cadangan', 'placeholder="pemulihan"', 'name="nama_ta"'],
            'tempat sampah' => ['sampah', 'Tempat sampah kosong.', 'name="backup_file"'],
            'log aktivitas' => ['log', 'placeholder="Cari aktivitas"', 'name="backup_file"'],
            'akun' => ['akun', 'Tambah Akun Pengguna', 'name="nama_kepala_sekolah"'],
        ];
    }

    public function test_admin_setting_rejects_an_unknown_tab(): void
    {
        $this->actingAs($this->user('admin', 1))
            ->get(route('admin.setting', ['tab' => 'unknown']))
            ->assertNotFound();
    }

    public function test_legacy_admin_pages_redirect_to_setting_tabs_and_keep_log_filters(): void
    {
        $this->actingAs($this->user('admin', 1))
            ->get(route('admin.log-aktivitas', ['lf' => 'admin', 'lq' => 'perubahan', 'page' => 2]))
            ->assertRedirect(route('admin.setting', [
                'tab' => 'log',
                'lf' => 'admin',
                'lq' => 'perubahan',
                'page' => 2,
            ]));

        $this->get(route('admin.sampah'))
            ->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
    }

    public function test_log_tab_preserves_filters_and_paginates_activity_rows(): void
    {
        for ($index = 1; $index <= 26; $index++) {
            DB::table('catatan_aktivitas')->insert([
                'peran' => 'admin',
                'aksi' => 'ubah_setting',
                'keterangan' => 'Log cocok '.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'created_at' => now()->addSeconds($index),
            ]);
        }

        $response = $this->actingAs($this->user('admin', 1))
            ->get(route('admin.setting', [
                'tab' => 'log',
                'lf' => 'admin',
                'lq' => 'cocok',
            ]));

        $response->assertOk()
            ->assertViewHas('lf', 'admin')
            ->assertViewHas('lq', 'cocok')
            ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 26 && $logs->count() === 25)
            ->assertSee('Log cocok 26')
            ->assertDontSee('Log cocok 01')
            ->assertSee('page=2', false)
            ->assertSee('tab=log', false)
            ->assertSee('lf=admin', false)
            ->assertSee('lq=cocok', false)
            ->assertSee('<nav class="admin-pagination" role="navigation" aria-label="Navigasi halaman data">', false)
            ->assertSee('<strong>26</strong> data', false)
            ->assertSee('id="current-password-log" type="password" data-toggle-sandi name="current_password"', false)
            ->assertSee('js/josbook-password-toggle.js', false);

        $this->assertSame(1, substr_count($response->getContent(), 'js/josbook-password-toggle.js'));
        $this->assertFileExists(public_path('js/josbook-password-toggle.js'));

        $response = $this->get(route('admin.log-aktivitas.export', ['lf' => 'admin', 'lq' => 'cocok']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $workbook = IOFactory::load($response->baseResponse->getFile()->getPathname());
        $sheet = $workbook->getActiveSheet();

        $this->assertSame(['Waktu', 'Pengguna', 'Aktivitas'], $sheet->toArray()[0]);
        $this->assertSame('A1:C27', $sheet->getAutoFilter()->getRange());
        $this->assertSame('A2', $sheet->getFreezePane());
        $workbook->disconnectWorksheets();
    }

    public function test_admin_can_delete_filtered_logs_and_the_deletion_is_audited(): void
    {
        $matchingId = DB::table('catatan_aktivitas')->insertGetId([
            'peran' => 'guru',
            'aksi' => 'ubah_nilai',
            'keterangan' => 'Log uji-hapus yang cocok',
            'created_at' => now()->subDays(31),
        ]);
        $otherId = DB::table('catatan_aktivitas')->insertGetId([
            'peran' => 'admin',
            'aksi' => 'ubah_setting',
            'keterangan' => 'Log lain',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($this->user('admin', 1))
            ->delete(route('admin.setting.log.hapus'), [
                'lf' => 'guru',
                'lq' => 'uji-hapus',
                'current_password' => 'PasswordLama123',
            ]);

        $response->assertRedirect(route('admin.setting', [
            'tab' => 'log',
            'lf' => 'guru',
            'lq' => 'uji-hapus',
        ]));
        $this->assertDatabaseMissing('catatan_aktivitas', ['id' => $matchingId]);
        $this->assertDatabaseHas('catatan_aktivitas', ['id' => $otherId]);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'hapus_log_aktivitas',
            'keterangan' => 'Menghapus 1 catatan aktivitas sesuai filter.',
        ]);
    }

    public function test_admin_cannot_delete_activity_logs_without_current_password(): void
    {
        $logId = DB::table('catatan_aktivitas')->insertGetId([
            'peran' => 'admin',
            'aksi' => 'log-terbaru',
            'keterangan' => 'Log yang harus tetap ada',
            'created_at' => now()->subDays(31),
        ]);

        $this->actingAs($this->user('admin', 1))
            ->delete(route('admin.setting.log.hapus'), ['lf' => 'admin'])
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('catatan_aktivitas', ['id' => $logId]);
        $this->assertSame(1, DB::table('catatan_aktivitas')->count());
    }

    public function test_admin_cannot_delete_activity_logs_from_the_last_30_days(): void
    {
        $logId = DB::table('catatan_aktivitas')->insertGetId([
            'peran' => 'admin',
            'aksi' => 'log-terbaru',
            'keterangan' => 'Log terbaru',
            'created_at' => now()->subDays(29),
        ]);

        $this->actingAs($this->user('admin', 1))
            ->delete(route('admin.setting.log.hapus'), [
                'lf' => 'admin',
                'current_password' => 'PasswordLama123',
            ])
            ->assertRedirect(route('admin.setting', ['tab' => 'log', 'lf' => 'admin', 'lq' => '']));

        $this->assertDatabaseHas('catatan_aktivitas', ['id' => $logId]);
        $this->assertSame(1, DB::table('catatan_aktivitas')->count());
    }

    public function test_non_admin_cannot_delete_activity_logs(): void
    {
        $this->actingAs($this->user('guru', 2))
            ->delete(route('admin.setting.log.hapus'), ['lf' => 'guru'])
            ->assertForbidden();

        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_account_tab_shows_staff_and_mobile_student_account_details(): void
    {
        DB::table('guru_biodata')->insert([
            'id' => 31,
            'nama' => 'Guru Terdaftar',
            'nip' => '198001012010011001',
        ]);
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'guru',
            'username' => '198001012010011001',
            'nama' => 'Nama Pendaftaran Guru',
            'email' => 'guru@example.test',
            'password' => 'hash',
            'aktif' => true,
            'guru_id' => 31,
            'terakhir_login_at' => now(),
        ]);
        DB::table('akun_pengguna')->insert([
            'id' => 3,
            'peran' => 'admin',
            'username' => 'admin-kedua',
            'nama' => 'Admin Kedua',
            'email' => 'admin-kedua@example.test',
            'password' => 'hash',
            'aktif' => true,
        ]);
        DB::table('siswa_biodata')->insert([
            'id' => 41,
            'nama_lengkap' => 'Siswa Terdaftar',
            'nisn' => '1234567890',
        ]);
        DB::table('akun_siswa')->insert([
            'username' => '1234567890',
            'email' => 'siswa@example.test',
            'siswa_id' => 41,
            'aktif' => true,
            'terakhir_login_at' => now(),
        ]);

        $response = $this->actingAs($this->user('admin', 1))
            ->get(route('admin.setting', ['tab' => 'akun']))
            ->assertOk();

        $response
            ->assertSee('Nama Pendaftaran Guru')
            ->assertSee('guru@example.test')
            ->assertSee('Nama Pengguna *')
            ->assertSee('Status Akun Guru *')
            ->assertSee(route('admin.setting.akun.profil', 2), false)
            ->assertDontSee(route('admin.setting.akun.reset-sandi', 2), false)
            ->assertSee(route('admin.setting.akun.reset-sandi', 3), false)
            ->assertSee('<dialog id="md-edit-akun-2" class="account-edit-dialog">', false)
            ->assertSee('<dialog id="md-reset-sandi-akun-3" class="account-edit-dialog">', false)
            ->assertSee('document.getElementById(\'md-edit-akun-2\').showModal()', false)
            ->assertSee('<dialog id="md-hapus-akun-2" class="account-edit-dialog">', false)
            ->assertSee(route('admin.setting.akun.hapus', 2), false)
            ->assertSee('id="current-password-reset-akun-3" type="password" data-toggle-sandi name="current_password"', false)
            ->assertSee('id="current-password-akun-3" type="password" data-toggle-sandi name="current_password"', false)
            ->assertSee('id="current-password-hapus-akun-2" type="password" data-toggle-sandi name="current_password"', false)
            ->assertSee('type="password" data-toggle-sandi name="password" style="width:100%" required placeholder="Minimal 8 karakter"', false)
            ->assertSee('js/josbook-password-toggle.js', false)
            ->assertDontSee('<dialog id="md-hapus-akun-1"', false)
            ->assertSee('Akun Siswa Mobile')
            ->assertSee('Siswa Terdaftar')
            ->assertSee('1234567890')
            ->assertSee('siswa@example.test')
            ->assertDontSee('josbook-sandi-sementara-dialog')
            ->assertDontSee('js/josbook-sandi-sementara.js');

        $html = (string) $response->getContent();
        $this->assertSame(1, substr_count($html, 'js/josbook-password-toggle.js'));
        $tableEnd = strpos($html, '</table>');
        $this->assertIsInt($tableEnd);
        $this->assertStringNotContainsString('name="current_password"', substr($html, 0, $tableEnd));
    }

    public function test_admin_account_reset_requires_the_current_password(): void
    {
        $passwordHash = Hash::make('PasswordLama123');
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'admin',
            'username' => 'admin-target',
            'email' => 'target@example.test',
            'password' => $passwordHash,
            'aktif' => true,
            'remember_token' => 'remember-token-lama',
        ]);

        $this->actingAs($this->user('admin', 1))
            ->from(route('admin.setting', ['tab' => 'akun']))
            ->post(route('admin.setting.akun.reset-sandi', 2))
            ->assertRedirect(route('admin.setting', ['tab' => 'akun']))
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('akun_pengguna', [
            'id' => 2,
            'password' => $passwordHash,
            'remember_token' => 'remember-token-lama',
            'wajib_ganti_password' => false,
        ]);
        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_teacher_cannot_reset_an_admin_account(): void
    {
        $this->actingAs($this->user('guru', 1))
            ->post(route('admin.setting.akun.reset-sandi', 2), [
                'current_password' => 'PasswordLama123',
            ])
            ->assertForbidden();

        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_admin_account_reset_rejects_a_teacher_target_and_a_missing_target(): void
    {
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'guru',
            'username' => 'guru-target',
            'email' => 'guru@example.test',
            'password' => Hash::make('PasswordLama123'),
            'aktif' => true,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->post(route('admin.setting.akun.reset-sandi', 2), [
                'current_password' => 'PasswordLama123',
            ])
            ->assertNotFound();

        $this->post(route('admin.setting.akun.reset-sandi', 99), [
            'current_password' => 'PasswordLama123',
        ])->assertNotFound();

        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_admin_account_reset_rejects_the_current_account(): void
    {
        DB::table('akun_pengguna')->insert([
            'id' => 1,
            'peran' => 'admin',
            'username' => 'admin-uji',
            'email' => 'admin@example.test',
            'password' => Hash::make('PasswordLama123'),
            'aktif' => true,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->post(route('admin.setting.akun.reset-sandi', 1), [
                'current_password' => 'PasswordLama123',
            ])
            ->assertForbidden();

        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_admin_can_reset_another_admin_account_and_close_its_sessions(): void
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
        DB::table('akun_pengguna')->insert([
            [
                'id' => 2,
                'peran' => 'admin',
                'username' => 'admin-target',
                'email' => 'target@example.test',
                'password' => Hash::make('PasswordLama123'),
                'aktif' => true,
                'wajib_ganti_password' => false,
                'remember_token' => 'remember-token-lama',
            ],
            [
                'id' => 3,
                'peran' => 'admin',
                'username' => 'admin-lain',
                'email' => 'lain@example.test',
                'password' => Hash::make('PasswordLama123'),
                'aktif' => true,
                'wajib_ganti_password' => false,
                'remember_token' => null,
            ],
        ]);
        foreach ([
            ['id' => 'target-sesi-1', 'user_id' => 2],
            ['id' => 'target-sesi-2', 'user_id' => 2],
            ['id' => 'admin-lain-sesi', 'user_id' => 3],
        ] as $sesi) {
            DB::table('sessions')->insert($sesi + [
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);
        }

        $response = $this->actingAs($this->user('admin', 1))
            ->post(route('admin.setting.akun.reset-sandi', 2), [
                'current_password' => 'PasswordLama123',
            ])
            ->assertRedirect(route('admin.setting', ['tab' => 'akun']))
            ->assertSessionHas('sandi_sementara');

        $sandiSementara = $response->getSession()->get('sandi_sementara.password');
        $akunTarget = Pengguna::query()->findOrFail(2);
        $this->assertSame(16, strlen($sandiSementara));
        $this->assertSame(1, preg_match('/^[A-Za-z0-9]{16}$/D', $sandiSementara));
        $this->assertTrue(Hash::check($sandiSementara, $akunTarget->password));
        $this->assertTrue($akunTarget->wajib_ganti_password);
        $this->assertNotSame('remember-token-lama', $akunTarget->getRememberToken());
        $this->assertSame(0, DB::table('sessions')->where('user_id', 2)->count());
        $this->assertDatabaseHas('sessions', ['id' => 'admin-lain-sesi', 'user_id' => 3]);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'pengguna_id' => 1,
            'peran' => 'admin',
            'aksi' => 'reset_sandi_admin_oleh_admin',
            'objek_id' => 2,
        ]);

        $keteranganLog = DB::table('catatan_aktivitas')
            ->where('aksi', 'reset_sandi_admin_oleh_admin')
            ->value('keterangan');
        $this->assertFalse(str_contains($keteranganLog, $sandiSementara), 'Temporary passwords must not be logged.');

        $halamanDenganSandi = $this->get(route('admin.setting', ['tab' => 'akun']))
            ->assertOk()
            ->assertSee('<dialog', false)
            ->assertSee('id="josbook-sandi-sementara-dialog"', false)
            ->assertSee('role="alertdialog"', false)
            ->assertSee('js/josbook-sandi-sementara.js', false)
            ->assertDontSee('class="note ok"');
        self::assertTrue(
            str_contains($halamanDenganSandi->getContent(), $sandiSementara),
            'The temporary password should appear in the one-time dialog.'
        );

        $halamanDimuatUlang = $this->get(route('admin.setting', ['tab' => 'akun']))
            ->assertOk()
            ->assertDontSee('id="josbook-sandi-sementara-dialog"', false);
        self::assertFalse(
            str_contains($halamanDimuatUlang->getContent(), $sandiSementara),
            'The temporary password should not appear after its one-time flash is consumed.'
        );
    }

    public function test_admin_can_update_account_name_and_email_and_profile_menu_hides_password_link(): void
    {
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'admin',
            'username' => 'admin-kedua',
            'nama' => null,
            'email' => 'admin-kedua@example.test',
            'password' => 'hash',
            'aktif' => true,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->put(route('admin.setting.akun.profil', 2), [
                'nama' => 'Nama Admin Baru',
                'email' => 'ADMIN-BARU@new.example.test',
                'username' => 'admin-baru',
                'current_password' => 'PasswordLama123',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('akun_pengguna', [
            'id' => 2,
            'nama' => 'Nama Admin Baru',
            'username' => 'admin-baru',
            'email' => 'admin-baru@new.example.test',
        ]);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'ubah_profil_akun',
            'objek_tipe' => 'akun_pengguna',
            'objek_id' => 2,
            'keterangan' => 'Memperbarui profil akun admin-kedua. Username: admin-kedua → admin-baru. Email: ad****@example.test → ad****@new.example.test.',
        ]);

        $admin = $this->user('admin', 1);
        $admin->setAttribute('nama', 'Nama Admin');

        $this->actingAs($admin)
            ->get(route('admin.setting'))
            ->assertOk()
            ->assertSee('Nama Admin')
            ->assertDontSee('Ganti password');
    }

    public function test_admin_cannot_change_another_admin_email_or_username_without_current_password(): void
    {
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'admin',
            'username' => 'admin-kedua',
            'nama' => 'Admin Kedua',
            'email' => 'admin-kedua@example.test',
            'password' => 'hash',
            'aktif' => true,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->from(route('admin.setting', ['tab' => 'akun']))
            ->put(route('admin.setting.akun.profil', 2), [
                'nama' => 'Admin Diubah',
                'email' => 'admin-baru@example.test',
                'username' => 'admin-baru',
            ])
            ->assertRedirect(route('admin.setting', ['tab' => 'akun']))
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('akun_pengguna', [
            'id' => 2,
            'username' => 'admin-kedua',
            'email' => 'admin-kedua@example.test',
            'nama' => 'Admin Kedua',
        ]);
        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_admin_can_change_another_admin_name_without_current_password(): void
    {
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'admin',
            'username' => 'admin-kedua',
            'nama' => 'Admin Kedua',
            'email' => 'admin-kedua@example.test',
            'password' => 'hash',
            'aktif' => true,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->put(route('admin.setting.akun.profil', 2), [
                'nama' => 'Nama Admin Diperbarui',
                'email' => 'admin-kedua@example.test',
                'username' => 'admin-kedua',
                'current_password' => '',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('akun_pengguna', [
            'id' => 2,
            'nama' => 'Nama Admin Diperbarui',
            'email' => 'admin-kedua@example.test',
            'username' => 'admin-kedua',
        ]);
    }

    public function test_admin_can_update_a_teacher_account_name_email_and_status(): void
    {
        DB::table('guru_biodata')->insert([
            'id' => 31,
            'nama' => 'Nama Data Guru',
            'nip' => '198001012010011001',
        ]);
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'guru',
            'username' => '198001012010011001',
            'nama' => 'Nama Pendaftaran',
            'email' => 'guru-lama@example.test',
            'password' => 'hash',
            'aktif' => true,
            'guru_id' => 31,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->put(route('admin.setting.akun.profil', 2), [
                'nama' => 'Nama Guru Diperbarui',
                'email' => 'guru-baru@example.test',
                'aktif' => '0',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('akun_pengguna', [
            'id' => 2,
            'username' => '198001012010011001',
            'nama' => 'Nama Guru Diperbarui',
            'email' => 'guru-baru@example.test',
            'aktif' => false,
        ]);
        $this->assertDatabaseHas('guru_biodata', [
            'id' => 31,
            'nama' => 'Nama Guru Diperbarui',
            'email' => 'guru-baru@example.test',
        ]);
        $this->assertSame('Nama Guru Diperbarui', Pengguna::findOrFail(2)->nama);
    }

    public function test_admin_cannot_change_an_admin_account_status_through_teacher_status_field(): void
    {
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'admin',
            'username' => 'admin-kedua',
            'nama' => 'Admin Kedua',
            'email' => 'admin-kedua@example.test',
            'password' => 'hash',
            'aktif' => true,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->put(route('admin.setting.akun.profil', 2), [
                'nama' => 'Admin Kedua',
                'email' => 'admin-kedua@example.test',
                'aktif' => '0',
            ])
            ->assertSessionHasErrors([
                'aktif' => 'Status akun hanya dapat diubah untuk akun guru.',
            ]);

        $this->assertDatabaseHas('akun_pengguna', [
            'id' => 2,
            'aktif' => true,
        ]);
        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_account_profile_update_rejects_an_email_used_by_another_account(): void
    {
        DB::table('akun_pengguna')->insert([
            [
                'id' => 2,
                'peran' => 'admin',
                'username' => 'admin-kedua',
                'nama' => 'Admin Kedua',
                'email' => 'admin-kedua@example.test',
                'password' => 'hash',
                'aktif' => true,
            ],
            [
                'id' => 3,
                'peran' => 'admin',
                'username' => 'admin-ketiga',
                'nama' => 'Admin Ketiga',
                'email' => 'admin-ketiga@example.test',
                'password' => 'hash',
                'aktif' => true,
            ],
        ]);

        $this->actingAs($this->user('admin', 1))
            ->from(route('admin.setting', ['tab' => 'akun']))
            ->put(route('admin.setting.akun.profil', 2), [
                'nama' => 'Nama Tidak Disimpan',
                'email' => 'ADMIN-KETIGA@EXAMPLE.TEST',
                'current_password' => 'PasswordLama123',
            ])
            ->assertRedirect(route('admin.setting', ['tab' => 'akun']))
            ->assertSessionHasErrors([
                'email' => 'Email ini sudah digunakan oleh akun lain.',
            ]);

        $this->assertDatabaseHas('akun_pengguna', [
            'id' => 2,
            'nama' => 'Admin Kedua',
            'email' => 'admin-kedua@example.test',
        ]);
        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $this->actingAs($this->user('admin', 1))
            ->delete(route('admin.setting.akun.hapus', 1))
            ->assertSessionHas('error', 'Anda tidak bisa menghapus akun sendiri.');

        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_admin_cannot_delete_an_account_without_current_password(): void
    {
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'guru',
            'username' => 'guru-belum-terhapus',
            'nama' => 'Guru Belum Terhapus',
            'email' => 'guru-belum-terhapus@example.test',
            'password' => 'hash',
            'aktif' => true,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->from(route('admin.setting', ['tab' => 'akun']))
            ->delete(route('admin.setting.akun.hapus', 2), ['_akun_hapus_id' => 2])
            ->assertRedirect(route('admin.setting', ['tab' => 'akun']))
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('akun_pengguna', ['id' => 2]);

        $this->get(route('admin.setting', ['tab' => 'akun']))
            ->assertOk()
            ->assertSee('<dialog id="md-hapus-akun-2" class="account-edit-dialog">', false)
            ->assertSee('document.getElementById(pendingDialogId)', false)
            ->assertSee('name="current_password"', false);
    }

    public function test_admin_cannot_delete_the_last_active_admin_account(): void
    {
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'admin',
            'username' => 'admin-terakhir',
            'nama' => 'Admin Terakhir',
            'email' => 'admin-terakhir@example.test',
            'password' => 'hash',
            'aktif' => true,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->from(route('admin.setting', ['tab' => 'akun']))
            ->delete(route('admin.setting.akun.hapus', 2), [
                'current_password' => 'PasswordLama123',
            ])
            ->assertSessionHas('error', 'Admin aktif terakhir tidak dapat dihapus.');

        $this->assertDatabaseHas('akun_pengguna', ['id' => 2]);
        $this->assertSame(0, DB::table('catatan_aktivitas')->count());

        $this->get(route('admin.setting', ['tab' => 'akun']))
            ->assertOk()
            ->assertSee('<div class="note err" role="alert" style="margin-bottom:14px">Admin aktif terakhir tidak dapat dihapus.</div>', false)
            ->assertSee('const hasAccountActionError = true;', false);
    }

    public function test_admin_account_deletion_is_audited(): void
    {
        DB::table('akun_pengguna')->insert([
            'id' => 2,
            'peran' => 'guru',
            'username' => 'guru-hapus',
            'nama' => 'Guru Hapus',
            'email' => 'guru-hapus@example.test',
            'password' => 'hash',
            'aktif' => true,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->delete(route('admin.setting.akun.hapus', 2), [
                'current_password' => 'PasswordLama123',
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('akun_pengguna', ['id' => 2]);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'hapus_akun',
            'objek_tipe' => 'akun_pengguna',
            'objek_id' => 2,
            'pengguna_id' => 1,
        ]);
    }

    public function test_non_admin_cannot_update_an_account_name_or_email(): void
    {
        $this->actingAs($this->user('guru', 2))
            ->put(route('admin.setting.akun.profil', 3), [
                'nama' => 'Nama Tidak Sah',
                'email' => 'tidak-sah@example.test',
            ])
            ->assertForbidden();

        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_year_tab_changes_the_active_year_and_semester(): void
    {
        DB::table('sekolah_tahun_ajaran')->insert([
            ['id' => 1, 'nama' => '2024/2025', 'sedang_berjalan' => true],
            ['id' => 2, 'nama' => '2025/2026', 'sedang_berjalan' => false],
        ]);

        $this->actingAs($this->user('admin', 1))
            ->get(route('admin.setting', ['tab' => 'tahun-ajaran']))
            ->assertOk()
            ->assertSee('name="ta_id"', false)
            ->assertSee('name="semester_berjalan"', false)
            ->assertSee(route('admin.setting.tahun-ajaran.aktif'), false);

        $this->post(route('admin.setting.tahun-ajaran.aktif'), [
            'ta_id' => 2,
            'semester_berjalan' => 'Genap',
        ])
            ->assertRedirect();

        $this->assertDatabaseHas('sekolah_tahun_ajaran', ['id' => 1, 'sedang_berjalan' => false]);
        $this->assertDatabaseHas('sekolah_tahun_ajaran', ['id' => 2, 'sedang_berjalan' => true]);
        $this->assertDatabaseHas('sekolah_pengaturan', [
            'kunci' => 'semester_berjalan',
            'isi' => 'Genap',
        ]);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'ubah_tahun_ajaran_berjalan',
            'keterangan' => 'Menetapkan 2025/2026 sebagai tahun ajaran berjalan dengan semester Genap.',
        ]);
    }

    public function test_year_tab_rejects_an_invalid_semester_without_changing_the_active_year(): void
    {
        DB::table('sekolah_tahun_ajaran')->insert([
            ['id' => 1, 'nama' => '2024/2025', 'sedang_berjalan' => true],
            ['id' => 2, 'nama' => '2025/2026', 'sedang_berjalan' => false],
        ]);

        $this->actingAs($this->user('admin', 1))
            ->from(route('admin.setting', ['tab' => 'tahun-ajaran']))
            ->post(route('admin.setting.tahun-ajaran.aktif'), [
                'ta_id' => 2,
                'semester_berjalan' => 'Semester 3',
            ])
            ->assertSessionHasErrors('semester_berjalan');

        $this->assertDatabaseHas('sekolah_tahun_ajaran', ['id' => 1, 'sedang_berjalan' => true]);
        $this->assertDatabaseHas('sekolah_tahun_ajaran', ['id' => 2, 'sedang_berjalan' => false]);
        $this->assertSame(0, DB::table('catatan_aktivitas')->count());
    }

    public function test_trash_tab_lists_records_and_keeps_restore_and_permanent_delete_actions(): void
    {
        foreach ([
            ['siswa_biodata', 11, ['nama_lengkap' => 'Siswa Pulih', 'nisn' => '1234567890', 'nomor_induk' => '1001']],
            ['siswa_biodata', 12, ['nama_lengkap' => 'Siswa Hapus Permanen', 'nisn' => '1234567891', 'nomor_induk' => '1002']],
            ['guru_biodata', 21, ['nama' => 'Guru Pulih', 'nip' => '198001012010011001', 'nuptk' => '001']],
            ['guru_biodata', 22, ['nama' => 'Guru Hapus Permanen', 'nip' => '198001012010011002', 'nuptk' => '002']],
        ] as [$table, $id, $attributes]) {
            DB::table($table)->insert([
                'id' => $id,
                ...$attributes,
                'deleted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($this->user('admin', 1))
            ->get(route('admin.setting', ['tab' => 'sampah']))
            ->assertOk()
            ->assertSee('Siswa Pulih')
            ->assertSee('Guru Pulih')
            ->assertSee(route('admin.sampah.pulihkan'), false)
            ->assertSee(route('admin.sampah.hapus-permanen'), false);

        foreach ([['siswa', 11], ['guru', 21]] as [$type, $id]) {
            $this->post(route('admin.sampah.pulihkan'), ['tipe' => $type, 'id' => $id])
                ->assertRedirect();
        }

        foreach ([['siswa', 12], ['guru', 22]] as [$type, $id]) {
            $this->delete(route('admin.sampah.hapus-permanen'), ['tipe' => $type, 'id' => $id])
                ->assertRedirect();
        }

        $this->assertDatabaseHas('siswa_biodata', ['id' => 11, 'deleted_at' => null]);
        $this->assertDatabaseHas('guru_biodata', ['id' => 21, 'deleted_at' => null]);
        $this->assertDatabaseMissing('siswa_biodata', ['id' => 12]);
        $this->assertDatabaseMissing('guru_biodata', ['id' => 22]);
    }

    public function test_downloaded_backup_contains_core_data_without_passwords_or_tokens(): void
    {
        Storage::fake('local');
        $this->seedBackupData();
        DB::table('akun_pengguna')->insert([
            'id' => 1,
            'peran' => 'admin',
            'username' => 'admin-uji',
            'password' => 'password-hash-secret',
        ]);
        DB::table('personal_access_tokens')->insert([
            'id' => 1,
            'token' => 'access-token-secret',
        ]);

        $response = $this->actingAs($this->user('admin', 1))
            ->post(route('admin.setting.cadangan.unduh'));

        $backup = CatatanCadangan::query()->firstOrFail();
        $response->assertDownload($backup->nama_file);
        $this->assertDatabaseHas('catatan_cadangan', [
            'nama_file' => $backup->nama_file,
            'dibuat_oleh' => 1,
        ]);
        Storage::disk('local')->assertExists($backup->lokasi);

        $contents = Storage::disk('local')->get($backup->lokasi);
        $payload = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('siswa_biodata', $payload['tables']);
        $this->assertArrayHasKey('siswa_nilai', $payload['tables']);
        $this->assertArrayHasKey('guru_biodata', $payload['tables']);
        $this->assertArrayNotHasKey('akun_pengguna', $payload['tables']);
        $this->assertArrayNotHasKey('personal_access_tokens', $payload['tables']);
        $this->assertStringNotContainsString('password-hash-secret', $contents);
        $this->assertStringNotContainsString('access-token-secret', $contents);
    }

    public function test_download_succeeds_and_removes_oldest_backup_when_retention_limit_is_exceeded(): void
    {
        Storage::fake('local');
        $oldBackups = [];

        foreach (range(1, 7) as $index) {
            $path = "cadangan/cadangan-lama-{$index}.json";
            Storage::disk('local')->put($path, '{}');
            $oldBackups[] = CatatanCadangan::query()->create([
                'nama_file' => "cadangan-lama-{$index}.json",
                'lokasi' => $path,
                'ukuran_byte' => 2,
                'dibuat_oleh' => 1,
                'created_at' => now()->subDays($index),
            ]);
        }

        $response = $this->actingAs($this->user('admin', 1))
            ->post(route('admin.setting.cadangan.unduh'));

        $latestBackup = CatatanCadangan::query()->orderByDesc('id')->firstOrFail();
        $response->assertDownload($latestBackup->nama_file);
        $this->assertSame(7, CatatanCadangan::query()->count());
        $this->assertDatabaseMissing('catatan_cadangan', ['id' => $oldBackups[0]->id]);
        Storage::disk('local')->assertMissing($oldBackups[0]->lokasi);
        Storage::disk('local')->assertExists($latestBackup->lokasi);
    }

    public function test_restoring_backup_replaces_changed_data_without_changing_login_credentials(): void
    {
        Storage::fake('local');
        $this->seedBackupData();
        DB::table('akun_pengguna')->insert([
            'id' => 1,
            'peran' => 'admin',
            'username' => 'admin-uji',
            'password' => 'password-hash-secret',
            'guru_id' => 51,
            'siswa_id' => 11,
        ]);

        $this->actingAs($this->user('admin', 1))
            ->post(route('admin.setting.cadangan.unduh'));
        $backup = CatatanCadangan::query()->firstOrFail();
        $contents = Storage::disk('local')->get($backup->lokasi);

        DB::table('siswa_biodata')->where('id', 11)->update(['nama_lengkap' => 'Nama Setelah Perubahan']);
        DB::table('siswa_biodata')->insert([
            'id' => 12,
            'nama_lengkap' => 'Siswa Tambahan',
            'nisn' => '1234567891',
        ]);
        DB::table('siswa_riwayat_kelas')->insert([
            'id' => 22,
            'siswa_id' => 12,
            'tahun_ajaran_id' => 2025,
            'kelas_id' => 41,
            'status' => 'Aktif',
        ]);
        DB::table('siswa_nilai')->delete();

        $response = $this->actingAs($this->user('admin', 1))
            ->post(route('admin.setting.cadangan.pulihkan'), [
                'backup_file' => UploadedFile::fake()->createWithContent('josbook.json', $contents),
                'konfirmasi' => 'pemulihan',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('siswa_biodata', [
            'id' => 11,
            'nama_lengkap' => 'Siswa Contoh',
        ]);
        $this->assertDatabaseMissing('siswa_biodata', ['id' => 12]);
        $this->assertDatabaseHas('siswa_nilai', [
            'id' => 31,
            'nilai_angka' => 88,
        ]);
        $this->assertDatabaseHas('akun_pengguna', [
            'id' => 1,
            'password' => 'password-hash-secret',
            'guru_id' => 51,
            'siswa_id' => 11,
        ]);
        $this->assertSame(2, CatatanCadangan::query()->count());
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'pulihkan_cadangan',
            'objek_tipe' => 'cadangan',
        ]);
    }

    public function test_restore_rejects_an_invalid_backup_structure_without_mutating_data(): void
    {
        Storage::fake('local');
        $this->seedBackupData();

        $response = $this->actingAs($this->user('admin', 1))
            ->post(route('admin.setting.cadangan.pulihkan'), [
                'backup_file' => UploadedFile::fake()->createWithContent('invalid.json', '{"format":"unknown"}'),
                'konfirmasi' => 'pemulihan',
            ]);

        $response->assertSessionHasErrors('backup_file');
        $this->assertDatabaseHas('siswa_biodata', [
            'id' => 11,
            'nama_lengkap' => 'Siswa Contoh',
        ]);
        $this->assertSame(0, CatatanCadangan::query()->count());
    }

    public function test_year_deletion_requires_the_exact_confirmation_before_creating_a_backup(): void
    {
        Storage::fake('local');
        $this->seedBackupData();

        $response = $this->actingAs($this->user('admin', 1))
            ->delete(route('admin.setting.tahun-ajaran.hapus-data'), [
                'tahun_ajaran_id' => 2025,
                'konfirmasi' => 'HAPUS',
            ]);

        $response->assertSessionHasErrors('konfirmasi');
        $this->assertDatabaseHas('siswa_riwayat_kelas', ['id' => 21]);
        $this->assertSame(0, CatatanCadangan::query()->count());
    }

    public function test_year_deletion_creates_a_backup_before_removing_academic_records(): void
    {
        Storage::fake('local');
        $this->seedBackupData();

        $response = $this->actingAs($this->user('admin', 1))
            ->delete(route('admin.setting.tahun-ajaran.hapus-data'), [
                'tahun_ajaran_id' => 2025,
                'konfirmasi' => 'HAPUS 2025/2026',
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sekolah_tahun_ajaran', ['id' => 2025, 'nama' => '2025/2026']);
        $this->assertDatabaseMissing('siswa_riwayat_kelas', ['id' => 21]);
        $this->assertDatabaseMissing('siswa_nilai', ['id' => 31]);
        $this->assertDatabaseMissing('siswa_kehadiran', ['id' => 32]);
        $this->assertDatabaseMissing('siswa_ekskul', ['id' => 33]);

        $backup = CatatanCadangan::query()->firstOrFail();
        Storage::disk('local')->assertExists($backup->lokasi);
        $payload = json_decode(Storage::disk('local')->get($backup->lokasi), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $payload['tables']['siswa_riwayat_kelas']);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'aksi' => 'hapus_data_tahun_ajaran',
            'objek_id' => 2025,
        ]);
    }

    public function test_non_admin_cannot_download_a_backup(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->user('guru', 2))
            ->post(route('admin.setting.cadangan.unduh'));

        $response->assertForbidden();
        $this->assertSame(0, CatatanCadangan::query()->count());
    }

    private function user(string $role, int $id): Pengguna
    {
        $user = new Pengguna([
            'peran' => $role,
            'username' => $role.'-uji',
            'aktif' => true,
            'password' => Hash::make('PasswordLama123'),
        ]);
        $user->setAttribute('id', $id);

        return $user;
    }

    private function seedBackupData(): void
    {
        DB::table('sekolah_identitas')->insert([
            'id' => 1,
            'nama' => 'SMA Contoh Negeri',
            'npsn' => '12345678',
            'alamat' => 'Jalan Pendidikan',
            'desa' => 'Desa Contoh',
            'kecamatan' => 'Kecamatan Contoh',
            'kabupaten' => 'Kabupaten Contoh',
            'provinsi' => 'Jawa Timur',
        ]);
        DB::table('sekolah_pengaturan')->insert([
            ['kunci' => 'semester_berjalan', 'isi' => 'Ganjil'],
            ['kunci' => 'kktp', 'isi' => '75'],
        ]);
        DB::table('sekolah_tahun_ajaran')->insert([
            ['id' => 2025, 'nama' => '2025/2026', 'sedang_berjalan' => true],
        ]);
        DB::table('sekolah_kelas')->insert([
            ['id' => 41, 'nama' => 'X-1', 'tingkat' => 'X'],
        ]);
        DB::table('sekolah_mapel')->insert([
            ['id' => 61, 'kode' => 'mtk', 'nama' => 'Matematika'],
        ]);
        DB::table('sekolah_mapel_per_tingkat')->insert([
            ['id' => 71, 'tingkat' => 'X', 'mapel_id' => 61, 'kelompok_mapel' => 'Wajib'],
        ]);
        DB::table('guru_biodata')->insert([
            'id' => 51,
            'nama' => 'Guru Contoh',
            'nip' => '198001012010011001',
        ]);
        DB::table('guru_wali_kelas')->insert([
            'id' => 52,
            'tahun_ajaran_id' => 2025,
            'kelas_id' => 41,
            'guru_id' => 51,
        ]);
        DB::table('guru_mengajar')->insert([
            'id' => 53,
            'tahun_ajaran_id' => 2025,
            'guru_id' => 51,
            'kelas_id' => 41,
            'mapel_id' => 61,
        ]);
        DB::table('siswa_biodata')->insert([
            'id' => 11,
            'nama_lengkap' => 'Siswa Contoh',
            'nisn' => '1234567890',
            'nomor_induk' => '1001',
        ]);
        DB::table('siswa_riwayat_kelas')->insert([
            'id' => 21,
            'siswa_id' => 11,
            'tahun_ajaran_id' => 2025,
            'kelas_id' => 41,
            'status' => 'Aktif',
        ]);
        DB::table('siswa_nilai')->insert([
            'id' => 31,
            'riwayat_kelas_id' => 21,
            'semester' => 'Ganjil',
            'mapel_id' => 61,
            'nilai_angka' => 88,
        ]);
        DB::table('siswa_kehadiran')->insert([
            'id' => 32,
            'riwayat_kelas_id' => 21,
            'semester' => 'Ganjil',
            'sakit' => 1,
            'izin' => 0,
            'alpa' => 0,
        ]);
        DB::table('siswa_ekskul')->insert([
            'id' => 33,
            'riwayat_kelas_id' => 21,
            'semester' => 'Ganjil',
            'nama_kegiatan' => 'Pramuka',
            'predikat' => 'Baik',
        ]);
    }

    private function createSchema(): void
    {
        $tableNames = [
            'sekolah_identitas',
            'sekolah_pengaturan',
            'sekolah_tahun_ajaran',
            'sekolah_kelas',
            'sekolah_mapel',
            'sekolah_mapel_per_tingkat',
            'catatan_tempat_sampah',
            'guru_biodata',
            'guru_wali_kelas',
            'guru_mengajar',
            'siswa_biodata',
            'siswa_berkas',
            'siswa_riwayat_kelas',
            'siswa_riwayat_mutasi',
            'siswa_nilai',
            'siswa_kehadiran',
            'siswa_ekskul',
            'siswa_pelacakan_alumni',
            'catatan_kenaikan_kelas',
            'import_format_tersimpan',
            'import_kamus_kolom',
            'import_kamus_mapel',
            'catatan_cadangan',
            'catatan_aktivitas',
            'akun_pengguna',
            'akun_siswa',
            'personal_access_tokens',
        ];

        foreach (array_reverse($tableNames) as $tableName) {
            Schema::dropIfExists($tableName);
        }

        $columnsByTable = [
            'sekolah_identitas' => [
                'nama' => 'string', 'npsn' => 'string', 'alamat' => 'string', 'desa' => 'string',
                'kecamatan' => 'string', 'kabupaten' => 'string', 'provinsi' => 'string',
                'nama_kepala_sekolah' => 'string', 'nip_kepala_sekolah' => 'string',
            ],
            'sekolah_pengaturan' => ['kunci' => 'string', 'isi' => 'string'],
            'sekolah_tahun_ajaran' => ['nama' => 'string', 'sedang_berjalan' => 'boolean'],
            'sekolah_kelas' => ['nama' => 'string', 'tingkat' => 'string'],
            'sekolah_mapel' => ['kode' => 'string', 'nama' => 'string'],
            'sekolah_mapel_per_tingkat' => [
                'tingkat' => 'string', 'mapel_id' => 'integer', 'kelompok_mapel' => 'string',
            ],
            'catatan_tempat_sampah' => [
                'keterangan' => 'string', 'jenis' => 'string', 'dihapus_oleh' => 'integer',
                'dipulihkan_at' => 'timestamp',
            ],
            'guru_biodata' => [
                'nama' => 'string', 'nip' => 'string', 'nuptk' => 'string', 'email' => 'string',
                'tempat_sampah_id' => 'integer', 'deleted_at' => 'timestamp',
            ],
            'guru_wali_kelas' => [
                'tahun_ajaran_id' => 'integer', 'kelas_id' => 'integer', 'guru_id' => 'integer',
            ],
            'guru_mengajar' => [
                'tahun_ajaran_id' => 'integer', 'guru_id' => 'integer', 'kelas_id' => 'integer',
                'mapel_id' => 'integer',
            ],
            'siswa_biodata' => [
                'nama_lengkap' => 'string', 'nisn' => 'string', 'nomor_induk' => 'string',
                'tempat_sampah_id' => 'integer', 'deleted_at' => 'timestamp',
            ],
            'siswa_berkas' => [
                'siswa_id' => 'integer', 'jenis' => 'string', 'nama_file' => 'string', 'lokasi' => 'string',
            ],
            'siswa_riwayat_kelas' => [
                'siswa_id' => 'integer', 'tahun_ajaran_id' => 'integer', 'kelas_id' => 'integer',
                'status' => 'string', 'tempat_sampah_id' => 'integer', 'deleted_at' => 'timestamp',
            ],
            'siswa_riwayat_mutasi' => [
                'siswa_id' => 'integer', 'riwayat_kelas_id' => 'integer',
                'dicatat_oleh' => 'integer', 'kelas_asal_id' => 'integer', 'kelas_tujuan_id' => 'integer',
            ],
            'siswa_nilai' => [
                'riwayat_kelas_id' => 'integer', 'semester' => 'string',
                'mapel_id' => 'integer', 'nilai_angka' => 'decimal',
            ],
            'siswa_kehadiran' => [
                'riwayat_kelas_id' => 'integer', 'semester' => 'string',
                'sakit' => 'integer', 'izin' => 'integer', 'alpa' => 'integer', 'kokurikuler' => 'text',
            ],
            'siswa_ekskul' => [
                'riwayat_kelas_id' => 'integer', 'semester' => 'string',
                'nama_kegiatan' => 'string', 'predikat' => 'string',
            ],
            'siswa_pelacakan_alumni' => [
                'siswa_id' => 'integer', 'jenis' => 'string', 'nama_tempat' => 'string',
                'keterangan' => 'string', 'tahun' => 'string',
            ],
            'catatan_kenaikan_kelas' => [
                'pengguna_id' => 'integer', 'kelas_asal_id' => 'integer',
                'tahun_ajaran_asal_id' => 'integer', 'tahun_ajaran_tujuan_id' => 'integer',
                'riwayat_baru' => 'text', 'data_sebelumnya' => 'text',
            ],
            'import_format_tersimpan' => [
                'nama' => 'string', 'jenis' => 'string', 'kode_struktur' => 'string',
                'pemetaan_kolom' => 'text', 'dibuat_oleh' => 'integer',
            ],
            'import_kamus_kolom' => [
                'jenis' => 'string', 'judul_di_excel' => 'string', 'kolom_tujuan' => 'string',
                'dibuat_oleh' => 'integer',
            ],
            'import_kamus_mapel' => [
                'mapel_id' => 'integer', 'nama_di_excel' => 'string',
            ],
            'catatan_cadangan' => [
                'nama_file' => 'string', 'lokasi' => 'string', 'ukuran_byte' => 'integer',
                'dibuat_oleh' => 'integer',
            ],
            'catatan_aktivitas' => [
                'pengguna_id' => 'integer', 'peran' => 'string', 'aksi' => 'string',
                'keterangan' => 'string', 'objek_tipe' => 'string', 'objek_id' => 'integer',
                'alamat_ip' => 'string',
            ],
            'akun_siswa' => [
                'username' => 'string', 'email' => 'string', 'siswa_id' => 'integer',
                'aktif' => 'boolean', 'terakhir_login_at' => 'timestamp',
            ],
        ];

        foreach ($columnsByTable as $tableName => $columns) {
            Schema::create($tableName, function (Blueprint $table) use ($columns, $tableName): void {
                $table->id();

                foreach ($columns as $name => $type) {
                    $column = match ($type) {
                        'integer' => $table->unsignedBigInteger($name),
                        'boolean' => $table->boolean($name),
                        'decimal' => $table->decimal($name, 5, 2),
                        'text' => $table->text($name),
                        'timestamp' => $table->timestamp($name),
                        default => $table->string($name),
                    };
                    $column->nullable();
                }

                if ($tableName === 'sekolah_pengaturan') {
                    $table->unique('kunci');
                }

                if ($tableName !== 'catatan_cadangan') {
                    $table->timestamps();
                } else {
                    $table->timestamp('created_at')->nullable();
                }
            });
        }

        Schema::create('akun_pengguna', function (Blueprint $table): void {
            $table->id();
            $table->string('peran');
            $table->string('username');
            $table->string('nama')->nullable();
            $table->string('email')->nullable();
            $table->string('password');
            $table->boolean('aktif')->default(true);
            $table->unsignedBigInteger('guru_id')->nullable();
            $table->unsignedBigInteger('siswa_id')->nullable();
            $table->timestamp('terakhir_login_at')->nullable();
            $table->boolean('wajib_ganti_password')->default(false);
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->string('token')->nullable();
        });
    }
}

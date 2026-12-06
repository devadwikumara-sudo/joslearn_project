<?php

namespace Tests\Feature;

use App\Models\Auth\Pengguna;
use App\Models\Guru\GuruBiodata;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
class W6GuruExperienceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'catatan_aktivitas',
            'catatan_kenaikan_kelas',
            'siswa_riwayat_kelas',
            'siswa_biodata',
            'akun_pengguna',
            'guru_wali_kelas',
            'guru_mengajar',
            'guru_biodata',
            'sekolah_pengaturan',
            'sekolah_mapel',
            'sekolah_kelas',
            'sekolah_tahun_ajaran',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('catatan_kenaikan_kelas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('kelas_asal_id');
            $table->unsignedBigInteger('tahun_ajaran_asal_id');
            $table->unsignedBigInteger('tahun_ajaran_tujuan_id')->nullable();
            $table->string('jenis_aksi', 30)->default('kenaikan');
            $table->integer('jumlah_siswa')->default(0);
            $table->timestamp('dibatalkan_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sekolah_tahun_ajaran', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 9);
            $table->boolean('sedang_berjalan')->default(false);
            $table->timestamps();
        });
        Schema::create('sekolah_pengaturan', function (Blueprint $table): void {
            $table->id();
            $table->string('kunci', 60);
            $table->string('isi')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('sekolah_kelas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 30);
            $table->string('tingkat', 3);
            $table->timestamps();
        });
        Schema::create('sekolah_mapel', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 3);
            $table->string('nama', 150);
            $table->timestamps();
        });
        Schema::create('guru_biodata', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 150);
            $table->string('nip', 30)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('guru_mengajar', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('kelas_id');
            $table->unsignedBigInteger('mapel_id');
            $table->timestamps();
        });
        Schema::create('guru_wali_kelas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->unsignedBigInteger('guru_id');
            $table->unsignedBigInteger('kelas_id');
            $table->timestamps();
        });
        Schema::create('akun_pengguna', function (Blueprint $table): void {
            $table->id();
            $table->string('peran');
            $table->string('username')->unique();
            $table->string('nama')->nullable();
            $table->string('email')->nullable();
            $table->string('password');
            $table->boolean('aktif')->default(true);
            $table->unsignedBigInteger('guru_id')->nullable();
            $table->boolean('wajib_ganti_password')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('siswa_biodata', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('tahun_lulus', 4)->nullable();
            $table->string('alasan_keluar')->nullable();
            $table->date('tanggal_keluar')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('siswa_riwayat_kelas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->unsignedBigInteger('kelas_id');
            $table->string('status');
            $table->softDeletes();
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

        DB::table('sekolah_tahun_ajaran')->insert([
            'id' => 1,
            'nama' => '2025/2026',
            'sedang_berjalan' => true,
        ]);
        DB::table('sekolah_pengaturan')->insert([
            'kunci' => 'semester_berjalan',
            'isi' => 'Ganjil',
        ]);
        DB::table('sekolah_kelas')->insert([
            ['id' => 1, 'nama' => 'X-1', 'tingkat' => 'X'],
            ['id' => 2, 'nama' => 'XI-1', 'tingkat' => 'XI'],
        ]);
        DB::table('sekolah_mapel')->insert([
            'id' => 1,
            'kode' => 'mtk',
            'nama' => 'Matematika',
        ]);
    }

    public function test_subject_teacher_home_shows_live_assignment_and_subject_menu_only(): void
    {
        $teacher = $this->createTeacher('Guru Mapel');
        $this->assignSubject($teacher, 1, 1);

        $response = $this->actingAs($teacher)->get(route('guru.beranda'));

        $response->assertOk()
            ->assertSee('Pengampu Matematika')
            ->assertSee('KELAS YANG DIAJAR')
            ->assertSee('X-1')
            ->assertSee('2025/2026')
            ->assertSee('Ganjil')
            ->assertSee('Beranda')
            ->assertSee('Input Nilai Mapel')
            ->assertSee('Import Data')
            ->assertSee('Log Aktivitas')
            ->assertSee('Setting')
            ->assertDontSee('Wali Kelas X-1')
            ->assertSee('Import Nilai Excel')
            ->assertDontSee('Import Kehadiran')
            ->assertDontSee('Import Ekskul')
            ->assertSee(route('guru.import-data'), false)
            ->assertDontSee(route('guru.import-nilai'), false)
            ->assertDontSee(route('guru.kenaikan-mutasi'), false);
        $this->assertSidebarMenuOrder($response->getContent(), [
            'beranda',
            'siswa',
            'input-nilai',
            'import-data',
            'setting',
        ]);

        $inputPage = $this->get(route('guru.input-nilai-mapel'));
        $inputPage->assertOk();
        $this->assertMatchesRegularExpression('/class="[^"]*\bon\b[^"]*" data-menu="input-nilai"/', $inputPage->getContent());

        $importPage = $this->get(route('guru.import-data', ['tab' => 'nilai']));
        $importPage->assertOk();
        $this->assertMatchesRegularExpression('/class="[^"]*\bon\b[^"]*" data-menu="import-data"/', $importPage->getContent());
    }

    public function test_homeroom_teacher_home_shows_active_students_and_homeroom_menu_only(): void
    {
        $teacher = $this->createTeacher('Wali Kelas');
        $this->assignHomeroom($teacher, 1);
        $this->createStudentHistory(1, 'Aktif');
        $this->createStudentHistory(1, 'Pindah keluar');

        $response = $this->actingAs($teacher)->get(route('guru.beranda'));

        $response->assertOk()
            ->assertSee('Wali Kelas X-1')
            ->assertSee('1 Siswa Aktif')
            ->assertSee('Beranda')
            ->assertSee('Import Data')
            ->assertSee('Kenaikan Kelas')
            ->assertSee('Log Aktivitas')
            ->assertSee('Setting')
            ->assertDontSee('Guru Mapel')
            ->assertDontSee('Input Nilai Mapel')
            ->assertDontSee('Import Nilai')
            ->assertDontSee('Import Kehadiran')
            ->assertDontSee('Import Ekskul')
            ->assertSee(route('guru.import-data'), false)
            ->assertSee(route('guru.kenaikan-mutasi'), false);
        $this->assertSidebarMenuOrder($response->getContent(), [
            'beranda',
            'siswa',
            'import-data',
            'kenaikan',
            'setting',
        ]);

        $promotionPage = $this->get(route('guru.kenaikan-mutasi', ['tab' => 'kenaikan']));
        $promotionPage->assertOk();
        $this->assertMatchesRegularExpression('/class="[^"]*\bon\b[^"]*" data-menu="kenaikan"/', $promotionPage->getContent());
    }

    public function test_homeroom_teacher_home_does_not_count_graduates_with_active_histories(): void
    {
        $teacher = $this->createTeacher('Wali Kelas');
        $this->assignHomeroom($teacher, 1);
        $this->createStudentHistory(1, 'Aktif');
        $graduatedStudentId = $this->createStudentHistory(1, 'Aktif');
        DB::table('siswa_biodata')->where('id', $graduatedStudentId)->update([
            'tahun_lulus' => '2025',
        ]);

        $this->actingAs($teacher)
            ->get(route('guru.beranda'))
            ->assertOk()
            ->assertSee('1 Siswa Aktif');
    }

    public function test_teacher_with_both_assignments_sees_both_home_cards_and_menus(): void
    {
        $teacher = $this->createTeacher('Guru Rangkap');
        $this->assignSubject($teacher, 1, 1);
        $this->assignHomeroom($teacher, 1);

        $response = $this->actingAs($teacher)->get(route('guru.beranda'));

        $response->assertOk()
            ->assertSee('Guru Mapel')
            ->assertSee('Wali Kelas X-1')
            ->assertSee('Input Nilai Mapel')
            ->assertSee('Import Data')
            ->assertSee('Kenaikan Kelas')
            ->assertSee('Import Nilai Excel')
            ->assertDontSee('Import Kehadiran')
            ->assertDontSee('Import Ekskul');
        $this->assertSidebarMenuOrder($response->getContent(), [
            'beranda',
            'siswa',
            'import-data',
            'kenaikan',
            'setting',
        ]);
        $this->assertSame(0, substr_count($response->getContent(), 'data-menu="input-nilai"'));
        $this->assertSame(1, substr_count($response->getContent(), 'data-menu="import-data"'));
    }

    public function test_dual_role_teacher_can_open_subject_input_from_import_data(): void
    {
        $teacher = $this->createTeacher('Guru Mapel dan Wali');
        $this->assignSubject($teacher, 1, 1);
        $this->assignHomeroom($teacher, 1);

        $response = $this->actingAs($teacher)
            ->get(route('guru.import-data', ['tab' => 'nilai']));

        $response->assertOk()
            ->assertSee('Input Nilai Mapel')
            ->assertSee(route('guru.input-nilai-mapel'), false);
        $this->assertSame(0, substr_count($response->getContent(), 'data-menu="input-nilai"'));
        $this->assertMatchesRegularExpression('/class="[^"]*\bon\b[^"]*" data-menu="import-data"/', $response->getContent());
        $this->assertSidebarMenuOrder($response->getContent(), [
            'beranda',
            'siswa',
            'import-data',
            'kenaikan',
            'setting',
        ]);
    }

    public function test_unassigned_teacher_sees_notice_and_is_denied_assignment_routes(): void
    {
        $teacher = $this->createTeacher('Guru Belum Ditugaskan');
        $response = $this->actingAs($teacher)
            ->get(route('guru.beranda'))
            ->assertOk()
            ->assertSee('belum memiliki penugasan mata pelajaran atau perwalian kelas')
            ->assertDontSee('Daftar Siswa')
            ->assertDontSee('Import Data');
        $this->assertSame(0, substr_count($response->getContent(), 'data-menu="import-data"'));
        $this->assertSame(0, substr_count($response->getContent(), 'data-menu="siswa"'));
        $this->get(route('guru.data-siswa'))->assertForbidden();

        foreach ([
            'guru.input-nilai-mapel',
            'guru.import-data',
            'guru.kenaikan-mutasi',
        ] as $routeName) {
            $this->get(route($routeName))->assertForbidden();
        }

        foreach (['guru.import-nilai', 'guru.import-ketidakhadiran', 'guru.import-ekskul'] as $routeName) {
            $this->followingRedirects()->get(route($routeName))->assertForbidden();
        }
    }

    public function test_teacher_without_running_academic_year_sees_warning_and_is_denied_input_routes(): void
    {
        $teacher = $this->createTeacher('Guru Tanpa Tahun Berjalan');
        $this->assignSubject($teacher, 1, 1);
        DB::table('sekolah_tahun_ajaran')->update(['sedang_berjalan' => false]);

        $this->actingAs($teacher)
            ->get(route('guru.beranda'))
            ->assertOk()
            ->assertSee('Belum ada tahun ajaran berjalan, hubungi admin.');

        $this->get(route('guru.input-nilai-mapel'))->assertForbidden();
    }

    public function test_teacher_activity_log_contains_only_the_authenticated_teachers_entries(): void
    {
        $teacher = $this->createTeacher('Guru Pemilik Log');
        $otherTeacher = $this->createTeacher('Guru Lain');
        DB::table('catatan_aktivitas')->insert([
            [
                'pengguna_id' => $teacher->id,
                'peran' => 'guru',
                'aksi' => 'aktivitas_milik_sendiri',
                'keterangan' => 'Aktivitas milik saya.',
            ],
            [
                'pengguna_id' => $otherTeacher->id,
                'peran' => 'guru',
                'aksi' => 'aktivitas_milik_guru_lain',
                'keterangan' => 'Aktivitas milik guru lain.',
            ],
        ]);

        $response = $this->actingAs($teacher)->get(route('guru.log-aktivitas'));

        $response->assertOk()
            ->assertSee('Aktivitas milik saya.')
            ->assertDontSee('Aktivitas milik guru lain.');
        $this->assertMatchesRegularExpression('/class="[^"]*\bon\b[^"]*" data-menu="setting"/', $response->getContent());
    }

    public function test_teacher_can_update_display_name_and_password_and_changes_are_logged(): void
    {
        $teacher = $this->createTeacher('Guru Sebelum');

        $settingResponse = $this->actingAs($teacher)
            ->get(route('guru.setting'))
            ->assertOk()
            ->assertSee('Nama Lengkap')
            ->assertSee('Keamanan Kata Sandi')
            ->assertSee(route('guru.log-aktivitas'), false)
            ->assertSee('id="password-lama" type="password" data-toggle-sandi name="password_lama"', false)
            ->assertSee('id="password-baru" type="password" data-toggle-sandi name="password_baru"', false)
            ->assertSee('id="password-baru-confirmation" type="password" data-toggle-sandi name="password_baru_confirmation"', false)
            ->assertSee('js/josbook-password-toggle.js', false);

        $this->assertSame(1, substr_count($settingResponse->getContent(), 'js/josbook-password-toggle.js'));

        $this->put(route('guru.setting.profil'), ['nama' => 'Guru Sesudah'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('guru_biodata', [
            'id' => $teacher->guru_id,
            'nama' => 'Guru Sesudah',
        ]);
        $this->assertDatabaseHas('akun_pengguna', [
            'id' => $teacher->id,
            'nama' => 'Guru Sesudah',
        ]);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'pengguna_id' => $teacher->id,
            'aksi' => 'ubah_nama_tampilan',
            'keterangan' => 'Mengubah nama tampilan guru dari Guru Sebelum menjadi Guru Sesudah.',
        ]);

        $this->put(route('guru.setting.password'), [
            'password_lama' => 'password-lama-uji',
            'password_baru' => 'password-baru-uji',
            'password_baru_confirmation' => 'password-baru-uji',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $teacher->refresh();
        $this->assertTrue(Hash::check('password-baru-uji', $teacher->password));
        $this->assertDatabaseHas('catatan_aktivitas', [
            'pengguna_id' => $teacher->id,
            'aksi' => 'ubah_kata_sandi',
        ]);
    }

    public function test_teacher_cannot_change_password_with_an_incorrect_current_password(): void
    {
        $teacher = $this->createTeacher('Guru Uji');
        $passwordHash = $teacher->password;

        $this->actingAs($teacher)
            ->put(route('guru.setting.password'), [
                'password_lama' => 'bukan-password-yang-benar',
                'password_baru' => 'password-baru-uji',
                'password_baru_confirmation' => 'password-baru-uji',
            ])
            ->assertSessionHasErrors([
                'password_lama' => 'Kata sandi saat ini tidak sesuai.',
            ]);

        $this->assertSame($passwordHash, $teacher->fresh()->password);
        $this->assertDatabaseMissing('catatan_aktivitas', [
            'pengguna_id' => $teacher->id,
            'aksi' => 'ubah_kata_sandi',
        ]);
    }

    private function createTeacher(string $name): Pengguna
    {
        $guru = GuruBiodata::query()->create([
            'nama' => $name,
            'nip' => 'NIP-'.str_replace(' ', '-', $name),
        ]);

        return Pengguna::query()->create([
            'peran' => 'guru',
            'username' => 'guru-'.strtolower(str_replace(' ', '-', $name)),
            'email' => null,
            'password' => 'password-lama-uji',
            'aktif' => true,
            'guru_id' => $guru->id,
            'wajib_ganti_password' => false,
        ]);
    }

    private function assignSubject(Pengguna $teacher, int $classId, int $subjectId): void
    {
        DB::table('guru_mengajar')->insert([
            'tahun_ajaran_id' => 1,
            'guru_id' => $teacher->guru_id,
            'kelas_id' => $classId,
            'mapel_id' => $subjectId,
        ]);
    }

    private function assignHomeroom(Pengguna $teacher, int $classId): void
    {
        DB::table('guru_wali_kelas')->insert([
            'tahun_ajaran_id' => 1,
            'guru_id' => $teacher->guru_id,
            'kelas_id' => $classId,
        ]);
    }

    private function createStudentHistory(int $classId, string $status): int
    {
        $studentId = DB::table('siswa_biodata')->insertGetId([
            'nama_lengkap' => 'Siswa Uji',
        ]);

        DB::table('siswa_riwayat_kelas')->insert([
            'siswa_id' => $studentId,
            'tahun_ajaran_id' => 1,
            'kelas_id' => $classId,
            'status' => $status,
        ]);

        return $studentId;
    }

    /**
     * @param  array<int, string>  $expected
     */
    private function assertSidebarMenuOrder(string $html, array $expected): void
    {
        preg_match_all('/data-menu="([^"]+)"/', $html, $matches);

        $this->assertSame($expected, $matches[1]);
    }
}

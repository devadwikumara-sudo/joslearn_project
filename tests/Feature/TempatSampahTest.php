<?php

namespace Tests\Feature;

use App\Models\Auth\Pengguna;
use App\Models\Guru\GuruBiodata;
use App\Models\SiswaBiodata;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TempatSampahTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::purge();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('j', 32))]);

        Schema::dropIfExists('guru_biodata');
        Schema::dropIfExists('siswa_biodata');
        Schema::dropIfExists('akun_pengguna');
        Schema::dropIfExists('catatan_aktivitas');

        Schema::create('akun_pengguna', function (Blueprint $table): void {
            $table->id();
            $table->string('peran');
            $table->string('username');
            $table->string('email');
            $table->string('password');
            $table->boolean('aktif')->default(true);
            $table->unsignedBigInteger('guru_id')->nullable();
            $table->unsignedBigInteger('siswa_id')->nullable();
            $table->boolean('wajib_ganti_password')->default(false);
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
        Schema::create('siswa_biodata', function (Blueprint $table): void {
            $table->id();
            $table->string('nisn')->nullable();
            $table->string('nomor_induk')->nullable();
            $table->string('nama_lengkap');
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('guru_biodata', function (Blueprint $table): void {
            $table->id();
            $table->string('nip')->nullable();
            $table->string('nuptk')->nullable();
            $table->string('nama');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('guru_biodata');
        Schema::dropIfExists('siswa_biodata');
        Schema::dropIfExists('akun_pengguna');
        Schema::dropIfExists('catatan_aktivitas');
        DB::purge();

        parent::tearDown();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.sampah'))->assertRedirect(route('login'));
    }

    public function test_teacher_cannot_open_the_trash(): void
    {
        $this->actingAs($this->makeUser('guru', 'guru-uji'))
            ->get(route('admin.setting', ['tab' => 'sampah']))
            ->assertForbidden();
    }

    public function test_trash_lists_only_deleted_students_and_teachers(): void
    {
        $this->makeSiswa('Siswa Aktif');
        $this->makeSiswa('Siswa Terhapus')->delete();
        $this->makeGuru('Guru Aktif');
        $this->makeGuru('Guru Terhapus')->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->get(route('admin.setting', ['tab' => 'sampah']));

        $response->assertOk();
        $response->assertViewHas('siswaTerhapus', fn ($items) => $items->count() === 1);
        $response->assertViewHas('guruTerhapus', fn ($items) => $items->count() === 1);
        $response->assertSee('Siswa Terhapus');
        $response->assertSee('Guru Terhapus');
        $response->assertDontSee('Siswa Aktif');
        $response->assertDontSee('Guru Aktif');
        $response->assertSee('id="trash-select-all"', false);
        $response->assertSee('name="selected[siswa][]"', false);
        $response->assertSee('name="selected[guru][]"', false);
    }

    public function test_most_recently_deleted_student_is_listed_first(): void
    {
        $lama = $this->makeSiswa('Dihapus Lama');
        $baru = $this->makeSiswa('Dihapus Baru');
        $lama->delete();
        $baru->delete();
        DB::table('siswa_biodata')->where('id', $lama->id)->update(['deleted_at' => now()->subDays(3)]);
        DB::table('siswa_biodata')->where('id', $baru->id)->update(['deleted_at' => now()->subHour()]);

        $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->get(route('admin.setting', ['tab' => 'sampah']))
            ->assertViewHas('siswaTerhapus', fn ($items) => $items->pluck('nama_lengkap')->all()
                === ['Dihapus Baru', 'Dihapus Lama']);
    }

    public function test_admin_can_restore_a_deleted_student(): void
    {
        $siswa = $this->makeSiswa('Budi Santoso');
        $siswa->delete();
        $this->assertSoftDeleted($siswa);

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'siswa', 'id' => $siswa->id]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas('success', 'Siswa Budi Santoso berhasil dipulihkan.');
        $this->assertNotSoftDeleted($siswa);
    }

    public function test_admin_cannot_restore_a_student_with_an_active_identifier_conflict(): void
    {
        $siswaAktif = $this->makeSiswa('Siswa Aktif');
        $siswaTerhapus = $this->makeSiswa('Siswa Terhapus');
        $siswaTerhapus->update(['nisn' => $siswaAktif->nisn]);
        $siswaTerhapus->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'siswa', 'id' => $siswaTerhapus->id]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas(
            'error',
            "Siswa Siswa Terhapus tidak dapat dipulihkan karena NISN {$siswaAktif->nisn} sudah dipakai siswa aktif lain."
        );
        $this->assertSoftDeleted($siswaTerhapus);
    }

    public function test_admin_cannot_restore_a_student_with_an_active_student_number_conflict(): void
    {
        $siswaAktif = $this->makeSiswa('Siswa Aktif');
        $siswaTerhapus = $this->makeSiswa('Siswa Terhapus');
        $siswaAktif->update(['nomor_induk' => 'NIS-001']);
        $siswaTerhapus->update(['nomor_induk' => 'NIS-001']);
        $siswaTerhapus->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'siswa', 'id' => $siswaTerhapus->id]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas(
            'error',
            'Siswa Siswa Terhapus tidak dapat dipulihkan karena nomor induk NIS-001 sudah dipakai siswa aktif lain.'
        );
        $this->assertSoftDeleted($siswaTerhapus);
    }

    public function test_admin_can_restore_a_deleted_teacher(): void
    {
        $guru = $this->makeGuru('Sari Wulandari');
        $guru->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'guru', 'id' => $guru->id]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas('success', 'Guru Sari Wulandari berhasil dipulihkan.');
        $this->assertNotSoftDeleted($guru);
    }

    public function test_admin_cannot_restore_a_teacher_with_an_active_identifier_conflict(): void
    {
        $guruAktif = $this->makeGuru('Guru Aktif');
        $guruTerhapus = $this->makeGuru('Guru Terhapus');
        $guruTerhapus->update(['nip' => '19870001']);
        $guruAktif->update(['nip' => '19870001']);
        $guruTerhapus->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'guru', 'id' => $guruTerhapus->id]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas(
            'error',
            'Guru Guru Terhapus tidak dapat dipulihkan karena NIP 19870001 sudah dipakai guru aktif lain.'
        );
        $this->assertSoftDeleted($guruTerhapus);
    }

    public function test_admin_cannot_restore_a_teacher_with_an_active_nuptk_conflict(): void
    {
        $guruAktif = $this->makeGuru('Guru Aktif');
        $guruTerhapus = $this->makeGuru('Guru Terhapus');
        $guruAktif->update(['nuptk' => '123456789012']);
        $guruTerhapus->update(['nuptk' => '123456789012']);
        $guruTerhapus->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'guru', 'id' => $guruTerhapus->id]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas(
            'error',
            'Guru Guru Terhapus tidak dapat dipulihkan karena NUPTK 123456789012 sudah dipakai guru aktif lain.'
        );
        $this->assertSoftDeleted($guruTerhapus);
    }

    public function test_restoring_an_unknown_type_changes_nothing(): void
    {
        $siswa = $this->makeSiswa('Budi Santoso');
        $siswa->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'kelas', 'id' => $siswa->id]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas('error', 'Tipe tidak dikenal.');
        $this->assertSoftDeleted($siswa);
    }

    public function test_restoring_a_missing_record_returns_not_found(): void
    {
        $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'siswa', 'id' => 9999])
            ->assertNotFound();
    }

    public function test_admin_can_permanently_delete_a_student_from_the_trash(): void
    {
        $siswa = $this->makeSiswa('Budi Santoso');
        $siswa->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->delete(route('admin.sampah.hapus-permanen'), ['tipe' => 'siswa', 'id' => $siswa->id]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas('success', 'Siswa Budi Santoso dihapus permanen.');
        $this->assertDatabaseMissing('siswa_biodata', ['id' => $siswa->id]);
    }

    public function test_admin_can_permanently_delete_a_teacher_from_the_trash(): void
    {
        $guru = $this->makeGuru('Sari Wulandari');
        $guru->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->delete(route('admin.sampah.hapus-permanen'), ['tipe' => 'guru', 'id' => $guru->id]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas('success', 'Guru Sari Wulandari dihapus permanen.');
        $this->assertDatabaseMissing('guru_biodata', ['id' => $guru->id]);
    }

    public function test_admin_can_batch_permanently_delete_selected_students_and_teachers_from_the_trash(): void
    {
        $siswaPertama = $this->makeSiswa('Siswa Terpilih Satu');
        $siswaKedua = $this->makeSiswa('Siswa Terpilih Dua');
        $guruTerpilih = $this->makeGuru('Guru Terpilih');
        $siswaTidakTerpilih = $this->makeSiswa('Siswa Tidak Terpilih');
        $siswaPertama->delete();
        $siswaKedua->delete();
        $guruTerpilih->delete();
        $siswaTidakTerpilih->delete();
        $admin = $this->makeUser('admin', 'admin-uji');

        $response = $this->actingAs($admin)
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->delete(route('admin.sampah.hapus-permanen-terpilih'), [
                'selected' => [
                    'siswa' => [$siswaPertama->id, $siswaKedua->id],
                    'guru' => [$guruTerpilih->id],
                ],
            ]);

        $response->assertRedirect(route('admin.setting', ['tab' => 'sampah']));
        $response->assertSessionHas('success', '3 data dari Tempat Sampah berhasil dihapus permanen.');
        $this->assertDatabaseMissing('siswa_biodata', ['id' => $siswaPertama->id]);
        $this->assertDatabaseMissing('siswa_biodata', ['id' => $siswaKedua->id]);
        $this->assertDatabaseMissing('guru_biodata', ['id' => $guruTerpilih->id]);
        $this->assertSoftDeleted($siswaTidakTerpilih);
        $this->assertDatabaseHas('catatan_aktivitas', [
            'pengguna_id' => $admin->id,
            'aksi' => 'hapus_permanen_sampah_massal',
            'keterangan' => 'Menghapus permanen 3 data dari Tempat Sampah (2 siswa, 1 guru).',
            'objek_tipe' => 'tempat_sampah',
        ]);
    }

    public function test_batch_permanent_delete_rejects_empty_selection(): void
    {
        $siswa = $this->makeSiswa('Siswa Tetap di Sampah');
        $siswa->delete();

        $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->delete(route('admin.sampah.hapus-permanen-terpilih'), ['selected' => []])
            ->assertRedirect(route('admin.setting', ['tab' => 'sampah']))
            ->assertSessionHasErrors('selected');

        $this->assertSoftDeleted($siswa);
        $this->assertDatabaseCount('catatan_aktivitas', 0);
    }

    public function test_batch_permanent_delete_does_not_remove_any_records_if_an_active_record_is_selected(): void
    {
        $siswaTerhapus = $this->makeSiswa('Siswa Terhapus');
        $siswaAktif = $this->makeSiswa('Siswa Aktif');
        $siswaTerhapus->delete();

        $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->delete(route('admin.sampah.hapus-permanen-terpilih'), [
                'selected' => ['siswa' => [$siswaTerhapus->id, $siswaAktif->id]],
            ])
            ->assertNotFound();

        $this->assertSoftDeleted($siswaTerhapus);
        $this->assertDatabaseHas('siswa_biodata', ['id' => $siswaAktif->id, 'deleted_at' => null]);
        $this->assertDatabaseCount('catatan_aktivitas', 0);
    }

    public function test_permanent_delete_with_an_unknown_type_changes_nothing(): void
    {
        $siswa = $this->makeSiswa('Budi Santoso');
        $siswa->delete();

        $response = $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->from(route('admin.setting', ['tab' => 'sampah']))
            ->delete(route('admin.sampah.hapus-permanen'), ['tipe' => 'kelas', 'id' => $siswa->id]);

        $response->assertSessionHas('error', 'Tipe tidak dikenal.');
        $this->assertSoftDeleted($siswa);
    }

    public function test_teacher_cannot_restore_or_permanently_delete(): void
    {
        $siswa = $this->makeSiswa('Budi Santoso');
        $siswa->delete();
        $teacher = $this->makeUser('guru', 'guru-uji');

        $this->actingAs($teacher)
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'siswa', 'id' => $siswa->id])
            ->assertForbidden();
        $this->actingAs($teacher)
            ->delete(route('admin.sampah.hapus-permanen'), ['tipe' => 'siswa', 'id' => $siswa->id])
            ->assertForbidden();
        $this->actingAs($teacher)
            ->delete(route('admin.sampah.hapus-permanen-terpilih'), [
                'selected' => ['siswa' => [$siswa->id]],
            ])
            ->assertForbidden();

        $this->assertSoftDeleted($siswa);
    }

    public function test_permanent_delete_must_not_remove_a_record_that_is_not_in_the_trash(): void
    {
        $aktif = $this->makeSiswa('Siswa Masih Aktif');

        $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->delete(route('admin.sampah.hapus-permanen'), ['tipe' => 'siswa', 'id' => $aktif->id]);

        $this->assertDatabaseHas('siswa_biodata', ['id' => $aktif->id]);
    }

    public function test_permanent_delete_must_not_remove_an_active_teacher(): void
    {
        $aktif = $this->makeGuru('Guru Masih Aktif');

        $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->delete(route('admin.sampah.hapus-permanen'), ['tipe' => 'guru', 'id' => $aktif->id]);

        $this->assertDatabaseHas('guru_biodata', ['id' => $aktif->id]);
    }

    public function test_restore_must_not_change_a_record_that_is_not_in_the_trash(): void
    {
        $siswaAktif = $this->makeSiswa('Siswa Masih Aktif');

        $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'siswa', 'id' => $siswaAktif->id])
            ->assertNotFound();

        $this->assertDatabaseHas('siswa_biodata', ['id' => $siswaAktif->id]);
    }

    public function test_restore_must_not_change_an_active_teacher(): void
    {
        $guruAktif = $this->makeGuru('Guru Masih Aktif');

        $this->actingAs($this->makeUser('admin', 'admin-uji'))
            ->post(route('admin.sampah.pulihkan'), ['tipe' => 'guru', 'id' => $guruAktif->id])
            ->assertNotFound();

        $this->assertDatabaseHas('guru_biodata', ['id' => $guruAktif->id]);
    }

    private function makeUser(string $role, string $username): Pengguna
    {
        return Pengguna::create([
            'peran' => $role,
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => 'kata-sandi-uji',
            'aktif' => true,
        ]);
    }

    private function makeSiswa(string $nama): SiswaBiodata
    {
        return SiswaBiodata::create([
            'nisn' => '00'.random_int(10000000, 99999999),
            'nomor_induk' => null,
            'nama_lengkap' => $nama,
        ]);
    }

    private function makeGuru(string $nama): GuruBiodata
    {
        return GuruBiodata::create([
            'nip' => null,
            'nuptk' => null,
            'nama' => $nama,
        ]);
    }
}

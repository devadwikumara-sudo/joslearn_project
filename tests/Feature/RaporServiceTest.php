<?php

namespace Tests\Feature;

use App\Models\SekolahKelas;
use App\Models\SekolahTahunAjaran;
use App\Models\SiswaBiodata;
use App\Models\SiswaRiwayatKelas;
use App\Services\RaporService;
use App\Services\SiswaMapelService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RaporServiceTest extends TestCase
{
    private const TABLES = [
        'siswa_ekskul',
        'siswa_kehadiran',
        'siswa_nilai',
        'siswa_riwayat_kelas',
        'siswa_mapel',
        'mapel_fase',
        'sekolah_mapel',
        'sekolah_kelas',
        'sekolah_tahun_ajaran',
        'siswa_biodata',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('siswa_biodata', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('nomor_induk')->nullable();
            $table->string('nisn')->nullable();
            $table->string('kelas_diterima')->nullable();
            $table->date('tanggal_diterima')->nullable();
        });
        Schema::create('sekolah_tahun_ajaran', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
        });
        Schema::create('sekolah_kelas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('tingkat');
        });
        Schema::create('siswa_riwayat_kelas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('kelas_id');
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->string('status')->default('Aktif');
            $table->softDeletes();
        });
        Schema::create('sekolah_mapel', function (Blueprint $table): void {
            $table->id();
            $table->string('kode');
            $table->string('nama');
        });
        Schema::create('mapel_fase', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('mapel_id');
            $table->string('fase');
            $table->string('kategori');
            $table->unsignedSmallInteger('urutan');
            $table->decimal('kktp', 5, 2);
        });
        Schema::create('siswa_mapel', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedBigInteger('mapel_id');
            $table->unsignedBigInteger('tahun_ajaran_id');
            $table->boolean('diampu_ganjil')->default(false);
            $table->boolean('diampu_genap')->default(false);
            $table->timestamps();
            $table->unique(['siswa_id', 'mapel_id', 'tahun_ajaran_id']);
        });
        Schema::create('siswa_nilai', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('riwayat_kelas_id');
            $table->string('semester');
            $table->unsignedBigInteger('mapel_id');
            $table->decimal('nilai_angka', 5, 2);
        });
        Schema::create('siswa_kehadiran', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('riwayat_kelas_id');
            $table->string('semester');
            $table->unsignedSmallInteger('sakit')->default(0);
            $table->unsignedSmallInteger('izin')->default(0);
            $table->unsignedSmallInteger('alpa')->default(0);
            $table->text('kokurikuler')->nullable();
        });
        Schema::create('siswa_ekskul', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('riwayat_kelas_id');
            $table->string('semester');
            $table->string('nama_kegiatan');
            $table->string('predikat')->nullable();
        });
    }

    protected function tearDown(): void
    {
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_x_report_uses_phase_categories_and_marks_missing_and_not_taught_values(): void
    {
        $this->seedBaseRecords();
        $this->insertSubject(1, 'Agama', [
            ['fase' => 'E', 'kategori' => 'wajib', 'urutan' => 1],
            ['fase' => 'F', 'kategori' => 'pilihan', 'urutan' => 2],
        ]);
        $this->insertSubject(2, 'Informatika', [
            ['fase' => 'E', 'kategori' => 'wajib', 'urutan' => 2],
        ]);
        $this->insertSubject(4, 'Pendidikan Pancasila', [
            ['fase' => 'E', 'kategori' => 'wajib', 'urutan' => 3],
        ]);
        $this->insertSubject(3, 'Muatan Lokal', [
            ['fase' => 'E', 'kategori' => 'mulok', 'urutan' => 1],
        ]);
        DB::table('siswa_mapel')->insert([
            $this->enrollment(1, 1, 1, true, true),
            $this->enrollment(1, 2, 1, false, true),
            $this->enrollment(1, 3, 1, true, true),
        ]);
        DB::table('siswa_nilai')->insert([
            ['riwayat_kelas_id' => 1, 'semester' => 'Ganjil', 'mapel_id' => 1, 'nilai_angka' => 80],
            ['riwayat_kelas_id' => 1, 'semester' => 'Genap', 'mapel_id' => 2, 'nilai_angka' => 70],
        ]);
        DB::table('siswa_kehadiran')->insert([
            ['riwayat_kelas_id' => 1, 'semester' => 'Ganjil', 'sakit' => 1, 'izin' => 2, 'alpa' => 3],
            ['riwayat_kelas_id' => 1, 'semester' => 'Genap', 'sakit' => 1, 'izin' => 2, 'alpa' => 3],
        ]);

        $report = app(RaporService::class)->susun($this->student(), $this->history('X'));

        $this->assertSame([
            'I. Mata Pelajaran Wajib',
            'II. Mata Pelajaran Pilihan',
            'III. Muatan Lokal',
        ], array_keys($report['kelompok_mapel']));
        $this->assertSame('X', $this->cell($report, 'Informatika', 'Ganjil')['tampilan']);
        $this->assertSame('', $this->cell($report, 'Agama', 'Genap')['tampilan']);
        $this->assertSame('belum_diinput', $this->cell($report, 'Pendidikan Pancasila', 'Ganjil')['status']);
        $this->assertSame('', $this->cell($report, 'Pendidikan Pancasila', 'Ganjil')['tampilan']);
        $this->assertSame(['Agama', 'Pendidikan Pancasila', 'Muatan Lokal'], $report['daftar_mapel_belum_diinput']);
        $this->assertSame('80,00', $report['semester']['Ganjil']['rata_rata_format']);
        $this->assertSame('70,00', $report['semester']['Genap']['rata_rata_format']);
        $this->assertTrue($report['semester']['Ganjil']['belum_lengkap']);
        $this->assertTrue($report['ada_nilai_belum_lengkap']);
        $this->assertContains(
            'Data absensi semester 1 dan semester 2 sama persis; mohon periksa kembali.',
            $report['peringatan']
        );
    }

    public function test_xi_choices_are_copied_to_xii_and_can_be_changed_by_admin(): void
    {
        $this->seedBaseRecords();
        $this->insertSubject(10, 'Mapel Wajib F', [
            ['fase' => 'F', 'kategori' => 'wajib', 'urutan' => 1],
        ]);
        $this->insertSubject(11, 'Fisika', [
            ['fase' => 'F', 'kategori' => 'pilihan', 'urutan' => 2],
        ]);
        $this->insertSubject(12, 'Kimia', [
            ['fase' => 'F', 'kategori' => 'pilihan', 'urutan' => 3],
        ]);

        $service = app(SiswaMapelService::class);
        $service->simpanPilihan(1, 1, [11], 'XI');
        $service->inisialisasi(1, 'XII', 2);
        $service->salinKeTahunBerikutnya(1, 1, 2);

        $raporService = app(RaporService::class);
        $student = $this->student();
        $xi = $raporService->susun($student, $this->history('XI', 1));
        $xii = $raporService->susun($student, $this->history('XII', 2));
        $this->assertSame(['Fisika'], $this->electives($xi));
        $this->assertSame(['Fisika'], $this->electives($xii));
        $this->assertContains('Kimia', $this->allSubjects($xi));
        $this->assertSame('X', $this->cell($xi, 'Kimia', 'Ganjil')['tampilan']);

        $service->simpanPilihan(1, 2, [12], 'XII');
        $updatedXii = $raporService->susun($student, $this->history('XII', 2));
        $this->assertSame(['Kimia'], $this->electives($updatedXii));
        $this->assertSame(['Fisika'], $this->electives(
            $raporService->susun($student, $this->history('XI', 1))
        ));
    }

    public function test_unpersisted_grade_placeholder_still_renders_the_phase_subject_catalog(): void
    {
        $this->seedBaseRecords();
        $this->insertSubject(20, 'Matematika', [
            ['fase' => 'E', 'kategori' => 'wajib', 'urutan' => 1],
        ]);
        $history = new SiswaRiwayatKelas;
        $history->setRelation('kelas', new SekolahKelas([
            'nama' => 'X-3',
            'tingkat' => 'X',
        ]));

        $report = app(RaporService::class)->susun($this->student(), $history);

        $this->assertSame(
            'Matematika',
            $report['kelompok_mapel']['I. Mata Pelajaran Wajib'][0]['nama']
        );
        $this->assertSame('', $this->cell($report, 'Matematika', 'Ganjil')['tampilan']);
    }

    private function seedBaseRecords(): void
    {
        DB::table('siswa_biodata')->insert([
            'id' => 1,
            'nama_lengkap' => 'Siswa Uji',
            'nomor_induk' => '1001',
            'nisn' => '1234567890',
            'kelas_diterima' => 'X',
            'tanggal_diterima' => '2025-07-01',
        ]);
        DB::table('sekolah_tahun_ajaran')->insert([
            ['id' => 1, 'nama' => '2025/2026'],
            ['id' => 2, 'nama' => '2026/2027'],
        ]);
        DB::table('sekolah_kelas')->insert([
            ['id' => 1, 'nama' => 'X-1', 'tingkat' => 'X'],
            ['id' => 2, 'nama' => 'XI-1', 'tingkat' => 'XI'],
            ['id' => 3, 'nama' => 'XII-1', 'tingkat' => 'XII'],
        ]);
        DB::table('siswa_riwayat_kelas')->insert([
            ['id' => 1, 'siswa_id' => 1, 'kelas_id' => 1, 'tahun_ajaran_id' => 1, 'status' => 'Aktif'],
            ['id' => 2, 'siswa_id' => 1, 'kelas_id' => 2, 'tahun_ajaran_id' => 1, 'status' => 'Aktif'],
            ['id' => 3, 'siswa_id' => 1, 'kelas_id' => 3, 'tahun_ajaran_id' => 2, 'status' => 'Aktif'],
        ]);
    }

    /**
     * @param  array<int, array{fase: string, kategori: string, urutan: int}>  $phases
     */
    private function insertSubject(int $id, string $name, array $phases): void
    {
        DB::table('sekolah_mapel')->insert([
            'id' => $id,
            'kode' => 'M'.$id,
            'nama' => $name,
        ]);

        foreach ($phases as $phase) {
            DB::table('mapel_fase')->insert([
                'mapel_id' => $id,
                'fase' => $phase['fase'],
                'kategori' => $phase['kategori'],
                'urutan' => $phase['urutan'],
                'kktp' => 75,
            ]);
        }
    }

    private function enrollment(int $studentId, int $subjectId, int $yearId, bool $odd, bool $even): array
    {
        return [
            'siswa_id' => $studentId,
            'mapel_id' => $subjectId,
            'tahun_ajaran_id' => $yearId,
            'diampu_ganjil' => $odd,
            'diampu_genap' => $even,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function student(): SiswaBiodata
    {
        $student = new SiswaBiodata([
            'nama_lengkap' => 'Siswa Uji',
            'nomor_induk' => '1001',
            'nisn' => '1234567890',
            'kelas_diterima' => 'X',
            'tanggal_diterima' => '2025-07-01',
        ]);
        $student->id = 1;
        $student->exists = true;

        return $student;
    }

    private function history(string $grade, int $yearId = 1): SiswaRiwayatKelas
    {
        $history = new SiswaRiwayatKelas;
        $history->id = $grade === 'X' ? 1 : ($grade === 'XI' ? 2 : 3);
        $history->siswa_id = 1;
        $history->tahun_ajaran_id = $yearId;
        $history->exists = true;
        $history->setRelation('kelas', new SekolahKelas([
            'nama' => $grade.'-1',
            'tingkat' => $grade,
        ]));
        $history->setRelation('tahunAjaran', new SekolahTahunAjaran([
            'nama' => $yearId === 1 ? '2025/2026' : '2026/2027',
        ]));

        return $history;
    }

    private function cell(array $report, string $subjectName, string $term): array
    {
        foreach ($report['kelompok_mapel'] as $subjects) {
            foreach ($subjects as $subject) {
                if ($subject['nama'] === $subjectName) {
                    return $subject['semester'][$term];
                }
            }
        }

        $this->fail("Subject {$subjectName} was not included in the report.");
    }

    private function electives(array $report): array
    {
        return collect($report['kelompok_mapel']['II. Mata Pelajaran Pilihan'])
            ->filter(static fn (array $subject): bool => collect($subject['semester'])
                ->contains(static fn (array $cell): bool => $cell['status'] !== 'tidak_diampu'))
            ->pluck('nama')
            ->all();
    }

    private function allSubjects(array $report): array
    {
        return collect($report['kelompok_mapel'])->flatten(1)->pluck('nama')->all();
    }
}

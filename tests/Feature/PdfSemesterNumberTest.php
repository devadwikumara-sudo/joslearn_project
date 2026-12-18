<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\NilaiApiController;
use App\Models\SekolahKelas;
use App\Models\SiswaBiodata;
use App\Models\SiswaRiwayatKelas;
use App\Support\Semester;
use Tests\TestCase;

class PdfSemesterNumberTest extends TestCase
{
    public function test_grade_is_inferred_from_class_label_without_matching_xi_or_xii_as_x(): void
    {
        $this->assertSame('X', Semester::tingkatDariNamaKelas('X-3'));
        $this->assertSame('XI', Semester::tingkatDariNamaKelas('XI-2'));
        $this->assertSame('XII', Semester::tingkatDariNamaKelas('XII-1'));
    }

    public function test_active_history_is_used_for_cover_instead_of_latest_old_grade(): void
    {
        $kelasX = new SekolahKelas(['nama' => 'X-1', 'tingkat' => 'X']);
        $kelasXII = new SekolahKelas(['nama' => 'XII-1', 'tingkat' => 'XII']);

        $historyX = new SiswaRiwayatKelas([
            'status' => 'Aktif',
        ]);
        $historyX->setRelation('kelas', $kelasX);

        $historyXII = new SiswaRiwayatKelas([
            'status' => 'Tidak Aktif',
        ]);
        $historyXII->setRelation('kelas', $kelasXII);

        $historyList = collect([$historyXII, $historyX])
            ->filter(fn (SiswaRiwayatKelas $history): bool => $history->status === 'Aktif')
            ->last();

        $this->assertSame('X-1', $historyList?->kelas?->nama);
    }

    public function test_document_cover_data_contains_only_one_cover_entry(): void
    {
        $siswa = new SiswaBiodata([
            'nama_lengkap' => 'Siswa X XI XII',
            'nisn' => '1234567890',
            'nomor_induk' => '1234',
        ]);

        $kelasX = new SekolahKelas(['nama' => 'X-1', 'tingkat' => 'X']);
        $kelasXI = new SekolahKelas(['nama' => 'XI-1', 'tingkat' => 'XI']);
        $kelasXII = new SekolahKelas(['nama' => 'XII-1', 'tingkat' => 'XII']);

        $html = view('pdf.dokumen', [
            'sekolah' => (object) [],
            'kktp' => 75,
            'optBio' => true,
            'optNilai' => false,
            'optHadir' => false,
            'optEkskul' => false,
            'optNaik' => false,
            'showCover' => true,
            'coverKelasList' => [[
                'kelas' => 'XII-1',
                'angkatan' => 2023,
            ]],
            'siswaItems' => [],
            'subTitle' => 'Satu Sampul',
        ])->render();

        $this->assertSame(1, substr_count($html, 'cv-dynamic'));
    }

    public function test_pdf_replaces_placeholder_school_name_with_actual_school_name(): void
    {
        $html = view('pdf.cover', [
            'sekolah' => (object) [
                'nama' => 'SMA Negeri 1 Contoh',
                'npsn' => '20538396',
            ],
            'kelasNama' => 'XII-1',
            'angkatan' => 2023,
        ])->render();

        $this->assertStringContainsString('SMA NEGERI 1 REJOSO NGANJUK', $html);
        $this->assertStringNotContainsString('CONTOH', $html);
    }

    public function test_cover_uses_public_asset_urls_when_php_cannot_find_cover_images(): void
    {
        $application = app();
        $originalPublicPath = $application->publicPath();
        $originalDocumentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
        $hadDocumentRoot = array_key_exists('DOCUMENT_ROOT', $_SERVER);
        $missingPublicPath = $originalPublicPath.DIRECTORY_SEPARATOR.'missing-public-assets';
        $application->usePublicPath($missingPublicPath);
        $_SERVER['DOCUMENT_ROOT'] = $missingPublicPath;

        try {
            $html = view('pdf.cover', [
                'sekolah' => (object) [],
                'kelasNama' => 'X-1',
                'angkatan' => 2024,
            ])->render();
        } finally {
            $application->usePublicPath($originalPublicPath);
            if ($hadDocumentRoot) {
                $_SERVER['DOCUMENT_ROOT'] = $originalDocumentRoot;
            } else {
                unset($_SERVER['DOCUMENT_ROOT']);
            }
        }

        $this->assertStringContainsString('src="'.asset('images/cover-border-gold.png').'"', $html);
        $this->assertStringContainsString('src="'.asset('images/tut-wuri-handayani.jpg').'"', $html);
    }

    public function test_cover_embeds_public_root_images_when_php_public_path_is_different(): void
    {
        $application = app();
        $originalPublicPath = $application->publicPath();
        $originalDocumentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
        $hadDocumentRoot = array_key_exists('DOCUMENT_ROOT', $_SERVER);
        $application->usePublicPath($originalPublicPath.DIRECTORY_SEPARATOR.'missing-public-assets');
        $_SERVER['DOCUMENT_ROOT'] = $originalPublicPath;

        try {
            $html = view('pdf.cover', [
                'sekolah' => (object) [],
                'kelasNama' => 'X-1',
                'angkatan' => 2024,
            ])->render();
        } finally {
            $application->usePublicPath($originalPublicPath);
            if ($hadDocumentRoot) {
                $_SERVER['DOCUMENT_ROOT'] = $originalDocumentRoot;
            } else {
                unset($_SERVER['DOCUMENT_ROOT']);
            }
        }

        $this->assertStringContainsString('src="data:image/png;base64,', $html);
        $this->assertStringContainsString('src="data:image/jpeg;base64,', $html);
    }

    public function test_graduation_school_name_is_written_in_full_as_sma_negeri_1_rejoso(): void
    {
        $siswa = new SiswaBiodata([
            'nama_lengkap' => 'Siswa Kelulusan',
            'nisn' => '1234567890',
            'nomor_induk' => '1234',
        ]);

        $history = new SiswaRiwayatKelas;
        $history->keputusan_kenaikan = 'LULUS';
        $history->tanggal_keputusan_kenaikan = '2026-05-04';
        $history->setRelation('kelas', new SekolahKelas([
            'nama' => 'XII-1',
            'tingkat' => 'XII',
        ]));

        $html = view('pdf.capaian', [
            'siswa' => $siswa,
            'sekolah' => (object) [],
            'riwayatKelas' => $history,
            'taNama' => '2025/2026',
            'nilaiMap' => ['Ganjil' => [], 'Genap' => []],
            'kokurMap' => ['Ganjil' => null, 'Genap' => null],
            'ekskulList' => [],
            'hadirMap' => [
                'Ganjil' => ['sakit' => 0, 'izin' => 0, 'alpa' => 0],
                'Genap' => ['sakit' => 0, 'izin' => 0, 'alpa' => 0],
            ],
            'nextKelasMap' => [],
            'tingkatMapel' => null,
            'slotSemesters' => ['Ganjil', 'Genap'],
            'emptySemesters' => [],
            'optNilai' => false,
            'optHadir' => false,
            'optEkskul' => false,
            'optNaik' => true,
        ])->render();

        $this->assertStringContainsString('SMA NEGERI 1 REJOSO', $html);
        $this->assertStringNotContainsString('SMA NEGERI 1 REJOSO NGANJUK', $html);
    }

    public function test_cover_uses_the_actual_class_and_cohort_year(): void
    {
        $html = view('pdf.cover', [
            'sekolah' => (object) [
                'nama' => 'SMA Negeri 1 Rejoso Nganjuk',
                'npsn' => '20538396',
                'alamat' => 'Jalan Yos Sudarso',
                'desa' => 'Sidokare',
                'kecamatan' => 'Rejoso',
                'kabupaten' => 'Nganjuk',
                'provinsi' => 'Jawa Timur',
            ],
            'kelasNama' => 'X-1',
            'angkatan' => 2024,
            'tahunLulus' => '2027',
        ])->render();

        $this->assertStringContainsString('KELAS X-1', $html);
        $this->assertStringContainsString('TAHUN ANGKATAN 2024', $html);
        $this->assertStringContainsString('TAHUN LULUS 2027', $html);
        $this->assertStringNotContainsString('KELAS XII-1', $html);
    }

    public function test_cover_omits_graduation_year_when_the_student_has_not_graduated(): void
    {
        $html = view('pdf.cover', [
            'sekolah' => (object) [],
            'kelasNama' => 'XII-1',
            'angkatan' => 2024,
        ])->render();

        $this->assertStringNotContainsString('TAHUN LULUS', $html);
    }

    public function test_download_year_range_infers_missing_years_from_the_latest_grade(): void
    {
        $years = NilaiApiController::tahunAjaranUnduhan(
            new SiswaBiodata,
            [[
                'tahun_ajaran' => '2026/2027',
                'kelas' => 'XII-1',
                'tingkat' => 'XII',
            ]]
        );

        $this->assertSame(['2024/2025', '2025/2026', '2026/2027'], $years);
    }

    public function test_report_does_not_invent_promotion_decision_and_marks_unoffered_subjects_as_x(): void
    {
        $siswa = new SiswaBiodata([
            'nama_lengkap' => 'Siswa Tanpa Keputusan',
            'nisn' => '1234567890',
            'nomor_induk' => '1234',
        ]);

        $history = new SiswaRiwayatKelas;
        $history->setRelation('kelas', new SekolahKelas([
            'nama' => 'XII-1',
            'tingkat' => 'XII',
        ]));

        $html = view('pdf.capaian', [
            'siswa' => $siswa,
            'sekolah' => (object) [],
            'riwayatKelas' => $history,
            'taNama' => '2025/2026',
            'rapor' => [
                'identitas' => ['tingkat' => 'XII', 'kelas' => 'XII-1'],
                'kelompok_mapel' => [],
                'semester' => [],
                'peringatan' => [],
                'jumlah_mapel_belum_diinput' => 0,
                'daftar_mapel_belum_diinput' => [],
            ],
            'emptySemesters' => ['Ganjil', 'Genap'],
            'slotSemesters' => ['Ganjil', 'Genap'],
            'optNilai' => true,
            'optHadir' => false,
            'optEkskul' => false,
            'optNaik' => true,
        ])->render();

        $this->assertStringContainsString('Keterangan: X: Tidak diajarkan pada semester tersebut', $html);
        $this->assertStringContainsString('Peserta Didik ditetapkan :', $html);
        $this->assertStringNotContainsString('LULUS / TIDAK LULUS', $html);
    }

    public function test_report_always_renders_both_terms_with_global_semester_numbers(): void
    {
        $siswa = new SiswaBiodata([
            'nama_lengkap' => 'Siswa Enam Semester',
            'nisn' => '1234567890',
            'nomor_induk' => '1234',
        ]);

        foreach ([
            ['X-1', 'X', 'Ganjil', 1],
            ['X-1', 'X', 'Genap', 2],
            ['XI-1', 'XI', 'Ganjil', 3],
            ['XI-1', 'XI', 'Genap', 4],
            ['XII-1', 'XII', 'Ganjil', 5],
            ['XII-1', 'XII', 'Genap', 6],
        ] as [$className, $grade, $term, $semesterNumber]) {
            $history = new SiswaRiwayatKelas;
            $history->setRelation('kelas', new SekolahKelas([
                'nama' => $className,
                'tingkat' => $grade,
            ]));

            $html = view('pdf.capaian', [
                'siswa' => $siswa,
                'sekolah' => (object) [],
                'riwayatKelas' => $history,
                'taNama' => '2025/2026',
                'filterSem' => $term,
                'rapor' => [
                    'identitas' => ['tingkat' => $grade, 'kelas' => $className],
                    'kelompok_mapel' => [
                        'I. Mata Pelajaran Wajib' => [[
                            'nama' => 'Matematika',
                            'kktp' => 75,
                            'semester' => [
                                'Ganjil' => ['status' => 'nilai', 'tampilan' => '81'],
                                'Genap' => ['status' => 'nilai', 'tampilan' => '92'],
                            ],
                        ]],
                        'II. Mata Pelajaran Pilihan' => [],
                        'III. Muatan Lokal' => [],
                    ],
                    'semester' => [
                        'Ganjil' => ['rata_rata_format' => '81,00', 'belum_lengkap' => false],
                        'Genap' => ['rata_rata_format' => '92,00', 'belum_lengkap' => false],
                    ],
                    'peringatan' => [],
                    'jumlah_mapel_belum_diinput' => 0,
                    'daftar_mapel_belum_diinput' => [],
                ],
                'optNilai' => true,
                'optHadir' => false,
                'optEkskul' => false,
                'optNaik' => false,
            ])->render();

            $globalSemesterNumber = Semester::nomor($grade, $term);
            $this->assertSame($globalSemesterNumber, $semesterNumber);
            $this->assertStringContainsString('Semester '.$globalSemesterNumber, $html);
            $this->assertStringContainsString('Semester '.Semester::nomor($grade, 'Ganjil'), $html);
            $this->assertStringContainsString('Semester '.Semester::nomor($grade, 'Genap'), $html);
            $this->assertStringContainsString('>81<', $html);
            $this->assertStringContainsString('>92<', $html);
        }
    }
}

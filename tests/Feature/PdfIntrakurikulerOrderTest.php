<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PdfCetakController;
use App\Models\SekolahKelas;
use App\Models\SiswaBiodata;
use App\Models\SiswaRiwayatKelas;
use App\Services\DokumenSiswaPdf;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class PdfIntrakurikulerOrderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'siswa_nilai',
            'siswa_kehadiran',
            'siswa_ekskul',
            'sekolah_mapel_per_tingkat',
            'sekolah_mapel',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('sekolah_mapel', function (Blueprint $table): void {
            $table->id();
            $table->string('kode');
            $table->string('nama');
        });
        Schema::create('sekolah_mapel_per_tingkat', function (Blueprint $table): void {
            $table->id();
            $table->string('tingkat');
            $table->unsignedBigInteger('mapel_id');
            $table->string('kelompok_mapel');
            $table->unsignedInteger('urutan');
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

        DB::table('sekolah_mapel')->insert([
            ['id' => 1, 'kode' => 'jaw', 'nama' => 'Bahasa Jawa'],
            ['id' => 2, 'kode' => 'agm', 'nama' => 'Pendidikan Agama dan Budi Pekerti'],
            ['id' => 3, 'kode' => 'fis', 'nama' => 'Fisika'],
            ['id' => 4, 'kode' => 'pnc', 'nama' => 'Pendidikan Pancasila'],
        ]);
        DB::table('sekolah_mapel_per_tingkat')->insert([
            ['tingkat' => 'XI', 'mapel_id' => 1, 'kelompok_mapel' => 'II. Muatan Lokal', 'urutan' => 1],
            ['tingkat' => 'XI', 'mapel_id' => 2, 'kelompok_mapel' => 'I. Mata Pelajaran Wajib', 'urutan' => 2],
            ['tingkat' => 'XI', 'mapel_id' => 3, 'kelompok_mapel' => 'II. Mata Pelajaran Pilihan', 'urutan' => 3],
            ['tingkat' => 'XI', 'mapel_id' => 4, 'kelompok_mapel' => 'I. Mata Pelajaran Wajib', 'urutan' => 4],
        ]);
        DB::table('siswa_nilai')->insert([
            ['riwayat_kelas_id' => 99, 'semester' => 'Ganjil', 'mapel_id' => 1, 'nilai_angka' => 85],
            ['riwayat_kelas_id' => 99, 'semester' => 'Ganjil', 'mapel_id' => 2, 'nilai_angka' => 80],
            ['riwayat_kelas_id' => 99, 'semester' => 'Ganjil', 'mapel_id' => 3, 'nilai_angka' => 90],
            ['riwayat_kelas_id' => 99, 'semester' => 'Ganjil', 'mapel_id' => 4, 'nilai_angka' => 88],
        ]);
    }

    protected function tearDown(): void
    {
        foreach ([
            'siswa_nilai',
            'siswa_kehadiran',
            'siswa_ekskul',
            'sekolah_mapel_per_tingkat',
            'sekolah_mapel',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_nilai_and_all_pdfs_render_categories_in_canonical_order(): void
    {
        $kelompokMapel = [
            'II. Muatan Lokal' => [
                'jaw' => 'Bahasa Jawa',
            ],
            'I. Mata Pelajaran Wajib' => [
                'agm' => 'Pendidikan Agama dan Budi Pekerti',
                'pnc' => 'Pendidikan Pancasila',
            ],
            'II. Mata Pelajaran Pilihan' => [
                'fis' => 'Fisika',
            ],
        ];
        $riwayat = new SiswaRiwayatKelas;
        $riwayat->id = 99;
        $riwayat->setRelation('kelas', new SekolahKelas([
            'nama' => 'XI-1',
            'tingkat' => 'XI',
        ]));
        $riwayat->setRelation('tahunAjaran', null);
        $viewFactory = app(ViewFactory::class);

        foreach (['nilai', 'all'] as $jenis) {
            [$html, $pdfBytes] = $this->buatPdf(
                $jenis,
                $kelompokMapel,
                $riwayat,
                $viewFactory
            );

            $kategori = [
                'I. Mata Pelajaran Wajib',
                'II. Mata Pelajaran Pilihan',
                'III. Muatan Lokal',
            ];
            $posisiKategori = array_map(
                static fn (string $kategori): int|false => strpos($html, $kategori),
                $kategori
            );
            $this->assertNotContains(false, $posisiKategori);
            $posisiTerurut = $posisiKategori;
            sort($posisiTerurut);
            $this->assertSame($posisiTerurut, $posisiKategori);
            foreach ($kategori as $index => $namaKategori) {
                $awal = strpos($html, $namaKategori);
                $akhir = $index + 1 < count($kategori)
                    ? strpos($html, '<tr class="gh">', $awal + strlen($namaKategori))
                    : strlen($html);
                $kelompokHtml = substr($html, $awal, $akhir - $awal);
                $this->assertMatchesRegularExpression(
                    '/<tr(?: class="[^"]+")?\s*>\s*<td>1<\/td>/',
                    $kelompokHtml
                );
            }
            $this->assertSame(1, substr_count($html, 'Bahasa Jawa'));
            $this->assertSame(1, substr_count($html, 'Fisika'));
            $this->assertSame(1, substr_count($html, 'Pendidikan Agama dan Budi Pekerti'));
            $this->assertSame(1, substr_count($html, 'Pendidikan Pancasila'));
            foreach ([80, 85, 88, 90] as $nilai) {
                $this->assertMatchesRegularExpression(
                    '/<td>'.$nilai.'(?:\.0+)?<\/td>/',
                    $html
                );
            }
            $this->assertStringStartsWith('%PDF-', $pdfBytes);
        }
    }

    public function test_empty_categories_remain_optional_or_can_be_preserved_for_nilai(): void
    {
        $kelompokMapel = [
            'Muatan Lokal' => [
                'jaw' => 'Bahasa Jawa',
            ],
        ];

        $all = DokumenSiswaPdf::urutkanKelompokMapel($kelompokMapel);
        $nilai = DokumenSiswaPdf::urutkanKelompokMapel($kelompokMapel, true);

        $this->assertSame([
            'III. Muatan Lokal' => [
                'jaw' => 'Bahasa Jawa',
            ],
        ], $all);
        $this->assertSame([
            'I. Mata Pelajaran Wajib' => [],
            'II. Mata Pelajaran Pilihan' => [],
            'III. Muatan Lokal' => [
                'jaw' => 'Bahasa Jawa',
            ],
        ], $nilai);
    }

    private function buatPdf(
        string $jenis,
        array $kelompokMapel,
        SiswaRiwayatKelas $riwayat,
        ViewFactory $viewFactory,
    ): array {
        $dataBuilder = [
            'tingkatMapel' => ['XI' => $kelompokMapel],
            'siswaItems' => [[
                'siswa' => null,
                'riwayat' => [[
                    'riwayatKelas' => $riwayat,
                    'nilaiMap' => [
                        'Ganjil' => [
                            'agm' => 80,
                            'pnc' => 88,
                            'fis' => 90,
                            'jaw' => 85,
                        ],
                        'Genap' => [],
                    ],
                ]],
            ]],
        ];
        $controller = Mockery::mock(PdfCetakController::class);
        $controller->shouldReceive('dataDokumen')->once()->andReturn($dataBuilder);
        $this->app->instance(PdfCetakController::class, $controller);

        $html = '';
        $mockViewFactory = Mockery::mock(ViewFactory::class);
        $mockViewFactory->shouldReceive('make')->once()->andReturnUsing(
            function (...$arguments) use ($viewFactory, $riwayat, &$html): ViewContract {
                [$viewName, $data] = $arguments;
                $this->assertSame('siswa-mobile.dokumen-lengkap', $viewName);
                $riwayatData = $data['siswaItems'][0]['riwayat'][0];

                $html = $viewFactory->make('pdf.capaian', [
                    'siswa' => new SiswaBiodata([
                        'nama_lengkap' => 'Siswa Uji',
                        'nisn' => '1234567890',
                        'nomor_induk' => '1234',
                    ]),
                    'sekolah' => (object) [],
                    'riwayatKelas' => $riwayat,
                    'taNama' => '2025/2026',
                    'kktp' => 75,
                    'filterSem' => 'Ganjil',
                    'nilaiMap' => $riwayatData['nilaiMap'],
                    'kokurMap' => ['Ganjil' => null, 'Genap' => null],
                    'ekskulList' => [],
                    'hadirMap' => [
                        'Ganjil' => ['sakit' => 0, 'izin' => 0, 'alpa' => 0],
                        'Genap' => ['sakit' => 0, 'izin' => 0, 'alpa' => 0],
                    ],
                    'nextKelasMap' => [],
                    'tingkatMapel' => $data['tingkatMapel'],
                    'slotSemesters' => ['Ganjil'],
                    'emptySemesters' => [],
                    'optNilai' => true,
                    'optHadir' => false,
                    'optEkskul' => false,
                    'optNaik' => false,
                ])->render();

                $view = Mockery::mock(ViewContract::class);
                $view->shouldReceive('render')->once()->andReturn($html);

                return $view;
            }
        );
        $this->app->instance(ViewFactory::class, $mockViewFactory);

        try {
            $pdf = app(DokumenSiswaPdf::class)->buat(
                new SiswaBiodata,
                $jenis,
                $riwayat,
                'Ganjil'
            );
            $pdfBytes = $pdf->output();
        } finally {
            $this->app->instance(ViewFactory::class, $viewFactory);
        }

        return [$html, $pdfBytes];
    }
}

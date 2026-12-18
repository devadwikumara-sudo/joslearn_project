<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PdfCetakController;
use App\Models\SekolahKelas;
use App\Models\SiswaBiodata;
use App\Models\SiswaRiwayatKelas;
use App\Services\DokumenSiswaPdf;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Mockery;
use Tests\TestCase;

class PdfIntrakurikulerOrderTest extends TestCase
{
    public function test_nilai_and_all_pdfs_render_categories_and_cells_from_the_shared_report(): void
    {
        $riwayat = $this->riwayat();
        $viewFactory = app(ViewFactory::class);

        foreach (['nilai', 'all'] as $jenis) {
            [$html, $adminHtml, $pdfBytes] = $this->buatPdf($jenis, $riwayat, $viewFactory);

            $kategori = [
                'I. Mata Pelajaran Wajib',
                'II. Mata Pelajaran Pilihan',
                'III. Muatan Lokal',
            ];
            $posisiKategori = array_map(
                static fn (string $namaKategori): int|false => strpos($html, $namaKategori),
                $kategori
            );
            $this->assertNotContains(false, $posisiKategori);
            $posisiTerurut = $posisiKategori;
            sort($posisiTerurut);
            $this->assertSame($posisiTerurut, $posisiKategori);

            foreach ([
                'Bahasa Jawa',
                'Fisika',
                'Pendidikan Agama dan Budi Pekerti',
                'Pendidikan Pancasila',
            ] as $namaMapel) {
                $this->assertStringContainsString($namaMapel, $html);
            }

            foreach (['80', '85', '88', '90', 'X', '85,75'] as $nilai) {
                $this->assertStringContainsString($nilai, $html);
                $this->assertStringContainsString($nilai, $adminHtml);
            }
            $this->assertStringNotContainsString('Belum diinput', $html);
            foreach ([
                'A. IDENTITAS PESERTA DIDIK',
                'B. INTRAKURIKULER',
                'C. KOKURIKULER',
                'D. EKSTRAKURIKULER',
                'E. KETIDAKHADIRAN',
                'F. KENAIKAN KELAS',
                'Semester 3',
                'Semester 4',
            ] as $section) {
                $this->assertStringContainsString($section, $html);
            }
            preg_match('/<table class="lt lt-intra academic-report-table">.*?<\/table>/s', $html, $pdfTable);
            preg_match('/<table class="lt lt-intra academic-report-table">.*?<\/table>/s', $adminHtml, $adminTable);
            $this->assertSame($pdfTable[0] ?? null, $adminTable[0] ?? null);
            $this->assertStringStartsWith('%PDF-', $pdfBytes);
        }
    }

    public function test_empty_categories_do_not_create_empty_rows_in_the_shared_report(): void
    {
        $html = app(ViewFactory::class)->make('rapor._laporan', [
            'siswa' => new SiswaBiodata(['nama_lengkap' => 'Siswa Uji']),
            'sekolah' => (object) [],
            'riwayatKelas' => $this->riwayat(),
            'taNama' => '2025/2026',
            'filterSem' => 'Ganjil',
            'rapor' => [
                'identitas' => [],
                'kelompok_mapel' => [
                    'I. Mata Pelajaran Wajib' => [],
                    'II. Mata Pelajaran Pilihan' => [],
                    'III. Muatan Lokal' => [],
                ],
                'semester' => [],
                'peringatan' => [],
                'jumlah_mapel_belum_diinput' => 0,
                'daftar_mapel_belum_diinput' => [],
            ],
            'slotSemesters' => ['Ganjil', 'Genap'],
            'emptySemesters' => [],
            'optNilai' => true,
            'optHadir' => false,
            'optEkskul' => false,
            'optNaik' => false,
        ])->render();

        $this->assertStringNotContainsString('<tr class="gh">', $html);
    }

    private function buatPdf(
        string $jenis,
        SiswaRiwayatKelas $riwayat,
        ViewFactory $viewFactory,
    ): array {
        $report = $this->rapor();
        $dataBuilder = [
            'siswaItems' => [[
                'siswa' => null,
                'riwayat' => [[
                    'riwayatKelas' => $riwayat,
                    'rapor' => $report,
                ]],
            ]],
        ];
        $controller = Mockery::mock(PdfCetakController::class);
        $controller->shouldReceive('dataDokumen')->once()->andReturn($dataBuilder);
        $this->app->instance(PdfCetakController::class, $controller);

        $html = '';
        $adminHtml = '';
        $mockViewFactory = Mockery::mock(ViewFactory::class);
        $mockViewFactory->shouldReceive('make')->once()->andReturnUsing(
            function (...$arguments) use ($viewFactory, $riwayat, &$html, &$adminHtml): ViewContract {
                [$viewName, $data] = $arguments;
                $this->assertSame('siswa-mobile.dokumen-lengkap', $viewName);
                $riwayatData = $data['siswaItems'][0]['riwayat'][0];

                $viewData = [
                    'siswa' => new SiswaBiodata([
                        'nama_lengkap' => 'Siswa Uji',
                        'nisn' => '1234567890',
                        'nomor_induk' => '1234',
                    ]),
                    'sekolah' => (object) [],
                    'riwayatKelas' => $riwayat,
                    'taNama' => '2025/2026',
                    'filterSem' => 'Ganjil',
                    'rapor' => $riwayatData['rapor'],
                    'slotSemesters' => ['Ganjil', 'Genap'],
                    'emptySemesters' => [],
                    'optNilai' => true,
                    'optHadir' => false,
                    'optEkskul' => false,
                    'optNaik' => false,
                ];
                $html = $viewFactory->make('rapor._laporan', $viewData)->render();
                $adminHtml = $viewFactory->make(
                    'rapor._laporan',
                    $viewData + ['adminPreview' => true]
                )->render();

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

        return [$html, $adminHtml, $pdfBytes];
    }

    private function rapor(): array
    {
        return [
            'identitas' => [
                'nama' => 'Siswa Uji',
                'nis' => '1234',
                'nisn' => '1234567890',
                'tingkat' => 'XI',
                'kelas' => 'XI-1',
            ],
            'kelompok_mapel' => [
                'I. Mata Pelajaran Wajib' => [
                    $this->mapel(2, 'Pendidikan Agama dan Budi Pekerti', 80),
                    $this->mapel(4, 'Pendidikan Pancasila', 88),
                ],
                'II. Mata Pelajaran Pilihan' => [
                    $this->mapel(3, 'Fisika', 90, ''),
                ],
                'III. Muatan Lokal' => [
                    $this->mapel(1, 'Bahasa Jawa', 85, 'X'),
                ],
            ],
            'semester' => [
                'Ganjil' => [
                    'rata_rata_format' => '85,75',
                    'belum_lengkap' => true,
                ],
                'Genap' => [
                    'rata_rata_format' => '-',
                    'belum_lengkap' => false,
                ],
            ],
            'ekskul' => [],
            'peringatan' => [],
            'jumlah_mapel_belum_diinput' => 1,
            'daftar_mapel_belum_diinput' => ['Fisika'],
        ];
    }

    private function mapel(int $id, string $nama, int $nilai, ?string $nilaiGenap = null): array
    {
        return [
            'id' => $id,
            'nama' => $nama,
            'kktp' => 75,
            'semester' => [
                'Ganjil' => [
                    'status' => 'nilai',
                    'tampilan' => (string) $nilai,
                ],
                'Genap' => [
                    'status' => $nilaiGenap === 'X' ? 'tidak_diampu' : 'belum_diinput',
                    'tampilan' => $nilaiGenap ?? '',
                ],
            ],
        ];
    }

    private function riwayat(): SiswaRiwayatKelas
    {
        $riwayat = new SiswaRiwayatKelas;
        $riwayat->id = 99;
        $riwayat->setRelation('kelas', new SekolahKelas([
            'nama' => 'XI-1',
            'tingkat' => 'XI',
        ]));
        $riwayat->setRelation('tahunAjaran', null);

        return $riwayat;
    }
}

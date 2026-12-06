<?php

namespace App\Services;

use App\Http\Controllers\Api\NilaiApiController;
use App\Http\Controllers\Admin\PdfCetakController;
use App\Models\SiswaBiodata;
use App\Models\SiswaRiwayatKelas;
use App\Support\FotoSiswa;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Http\Request;

/**
 * PDF dokumen siswa untuk aplikasi mobile.
 *
 * Isinya identik dengan halaman cetak web (Buku Induk register A-I, capaian nilai,
 * kokurikuler, ekskul, kehadiran, kenaikan kelas): data dibangun oleh builder yang
 * sama (PdfCetakController::dataDokumen) dan partial yang sama (pdf.register,
 * pdf.capaian). Hanya stylesheet-nya yang disesuaikan dengan DomPDF.
 */
class DokumenSiswaPdf
{
    /** F4 (215 x 330 mm) dalam poin, sama dengan ukuran bawaan cetak web. */
    private const KERTAS_F4 = [0, 0, 609.45, 935.43];

    private const KELOMPOK_MAPEL = [
        'I. Mata Pelajaran Wajib',
        'II. Mata Pelajaran Pilihan',
        'III. Muatan Lokal',
    ];

    /** Pilihan isi per jenis unduhan; sama dengan preset toolbar halaman cetak web. */
    private const ISI = [
        'bio' => ['bio'],
        'nilai' => ['nilai'],
        'hadir' => ['hadir'],
        'ekskul' => ['ekskul'],
        'all' => ['bio', 'nilai', 'hadir', 'ekskul', 'naik'],
    ];

    /**
     * Nilai variabel CSS layout web. DomPDF tidak mengenal var(--x), padahal beberapa
     * style inline pada partial memakainya, jadi diganti dengan warna sebenarnya.
     */
    private const VARIABEL_CSS = [
        'jb-navy-950' => '#061938', 'jb-navy-900' => '#0a2540', 'jb-navy-800' => '#0f3661',
        'jb-navy-700' => '#154c8a', 'jb-blue-600' => '#2563eb', 'jb-blue-500' => '#3b82f6',
        'jb-blue-100' => '#dbeafe', 'jb-blue-50' => '#eff6ff', 'jb-gold-800' => '#92400e',
        'jb-gold-600' => '#d97706', 'jb-gold-500' => '#f59e0b', 'jb-gold-400' => '#fbbf24',
        'jb-gold-100' => '#fef3c7', 'jb-gold-50' => '#fffbeb', 'jb-slate-900' => '#0f172a',
        'jb-slate-800' => '#1e293b', 'jb-slate-700' => '#334155', 'jb-slate-600' => '#475569',
        'jb-slate-400' => '#94a3b8', 'jb-slate-300' => '#cbd5e1', 'jb-slate-200' => '#e2e8f0',
        'jb-slate-100' => '#f1f5f9', 'jb-slate-50' => '#f8fafc', 'p' => '#0f3661',
        'p2' => '#154c8a', 'a' => '#d97706', 'bg' => '#0b1523', 'ln' => '#cbd5e1',
        'mu' => '#94a3b8',
    ];

    /**
     * @param  string  $jenis  bio | nilai | hadir | ekskul | all
     * @param  SiswaRiwayatKelas|null  $riwayat  riwayat kelas pada periode yang sudah diperiksa terbuka
     * @param  string|null  $semester  Ganjil | Genap (periode yang sudah diperiksa terbuka)
     * @param  array<string, mixed>|null  $filterSemua  Filter halaman PDF seperti web
     */
    public function buat(
        SiswaBiodata $siswa,
        string $jenis,
        ?SiswaRiwayatKelas $riwayat,
        ?string $semester,
        ?array $filterSemua = null
    ): DomPdf {
        $isi = $filterSemua === null
            ? self::ISI[$jenis]
            : array_keys(array_filter([
                'bio' => $filterSemua['bio'],
                'nilai' => $filterSemua['nilai'],
                'hadir' => $filterSemua['hadir'],
                'ekskul' => $filterSemua['ekskul'],
                'naik' => $filterSemua['naik'],
            ]));

        // Partial web mengisi "NAIK"/"LULUS" dan tanggal hari ini bila keputusan belum ada.
        // Untuk siswa yang periodenya masih berjalan itu menyesatkan, jadi bagian Kenaikan
        // Kelas hanya dicetak setelah keputusannya benar-benar tersimpan.
        if ($filterSemua === null && ! filled($riwayat?->keputusan_kenaikan)) {
            $isi = array_values(array_diff($isi, ['naik']));
        }

        $parameter = ['filter_applied' => '1', 'paper' => 'F4'];
        foreach ($isi as $pilihan) {
            $parameter[$pilihan] = '1';
        }

        if ($filterSemua !== null) {
            $parameter += [
                'sem' => $filterSemua['sem'],
                'kelas_filter' => $filterSemua['kelas_filter'],
                'ta' => $filterSemua['ta'],
                'hide_empty' => $filterSemua['hide_empty'] ? '1' : '0',
                'allowed_ta' => $filterSemua['allowed_ta'],
            ];
            if ($filterSemua['sem'] === 'Semua') {
                $parameter['slots'] = $filterSemua['slots'];
                $parameter['slots_present'] = '1';
            }
        } elseif ($jenis !== 'bio' && $riwayat?->tahunAjaran && $semester) {
            // Legacy all downloads still use the selected open period.
            $parameter['ta'] = $riwayat->tahunAjaran->nama;
            $parameter['sem'] = $semester;
            if ($riwayat->kelas) {
                $parameter['kelas_filter'] = $riwayat->kelas->nama;
            }
        }

        $data = app(PdfCetakController::class)->dataDokumen(
            Request::create('/', 'GET', $parameter),
            [$siswa->id]
        );

        if ($filterSemua !== null && in_array('naik', $isi, true)) {
            $adaKeputusanKenaikan = collect($data['siswaItems'][0]['riwayat'] ?? [])
                ->contains(static fn (array $riwayatData): bool => filled(
                    $riwayatData['riwayatKelas']->keputusan_kenaikan
                ));
            if (! $adaKeputusanKenaikan) {
                $isi = array_values(array_diff($isi, ['naik']));
                $data['optNaik'] = false;
            }
        }

        if ($jenis === 'nilai' && $riwayat && $semester) {
            $tingkat = (string) ($riwayat->kelas?->tingkat
                ?? \App\Support\Semester::tingkatDariNamaKelas($riwayat->kelas?->nama ?? ''));
            $dataSemester = NilaiApiController::ambilDataSemester(
                $riwayat->id,
                $tingkat,
                $semester
            );

            $mapelByCategory = array_fill_keys(self::KELOMPOK_MAPEL, []);
            $kategoriByNama = [];
            $urutanByKategoriNama = [];
            $urutanKategori = array_fill_keys(self::KELOMPOK_MAPEL, 0);
            foreach ($data['tingkatMapel'] as $mapelPerTingkat) {
                foreach ($mapelPerTingkat as $namaKelompok => $daftarMapel) {
                    $kategori = self::kategoriMapel($namaKelompok);
                    foreach ($daftarMapel as $namaMapel) {
                        $kategoriByNama[$namaMapel] ??= $kategori;
                        $urutanByKategoriNama[$kategori][$namaMapel]
                            ??= $urutanKategori[$kategori]++;
                    }
                }
            }

            $mapelKeyByNama = [];
            $posisi = 0;
            foreach ($data['tingkatMapel'][$tingkat] ?? [] as $namaKelompok => $daftarMapel) {
                $kategori = self::kategoriMapel($namaKelompok);
                foreach ($daftarMapel as $namaMapel) {
                    $kode = 'kurikulum_'.$posisi;
                    $mapelByCategory[$kategori][] = [
                        'kode' => $kode,
                        'nama' => $namaMapel,
                        'urutan' => $urutanByKategoriNama[$kategori][$namaMapel] ?? $posisi,
                        'posisi' => $posisi++,
                    ];
                    $mapelKeyByNama[$namaMapel] = $kode;
                }
            }

            $nilaiPerMapel = [];
            foreach ($dataSemester['nilai'] as $index => $item) {
                $namaMapel = $item['mapel'];
                $kode = $mapelKeyByNama[$namaMapel] ?? null;
                if ($kode === null) {
                    $kategori = filled($item['kelompok'])
                        ? self::kategoriMapel($item['kelompok'])
                        : ($kategoriByNama[$namaMapel] ?? self::KELOMPOK_MAPEL[1]);
                    $kode = 'nilai_'.$index;
                    $mapelByCategory[$kategori][] = [
                        'kode' => $kode,
                        'nama' => $namaMapel,
                        'urutan' => $urutanByKategoriNama[$kategori][$namaMapel] ?? PHP_INT_MAX,
                        'posisi' => $posisi++,
                    ];
                    $mapelKeyByNama[$namaMapel] = $kode;
                }
                $nilaiPerMapel[$kode] = $item['nilai'];
            }

            $mapelPerKelompok = [];
            foreach (self::KELOMPOK_MAPEL as $kelompok) {
                usort(
                    $mapelByCategory[$kelompok],
                    static fn (array $a, array $b): int => ($a['urutan'] <=> $b['urutan'])
                        ?: ($a['posisi'] <=> $b['posisi'])
                );
                foreach ($mapelByCategory[$kelompok] as $mapel) {
                    $mapelPerKelompok[$kelompok][$mapel['kode']] = $mapel['nama'];
                }
            }
            $data['tingkatMapel'] = [
                $tingkat => self::urutkanKelompokMapel($mapelPerKelompok, true),
            ];
            foreach ($data['siswaItems'][0]['riwayat'] as &$riwayatData) {
                if ($riwayatData['riwayatKelas']->id !== $riwayat->id) {
                    continue;
                }
                $riwayatData['nilaiMap'] = [
                    'Ganjil' => $semester === 'Ganjil' ? $nilaiPerMapel : [],
                    'Genap' => $semester === 'Genap' ? $nilaiPerMapel : [],
                ];
                break;
            }
            unset($riwayatData);
        }

        if ($jenis === 'all') {
            foreach ($data['tingkatMapel'] as $tingkat => $mapelPerKelompok) {
                $data['tingkatMapel'][$tingkat] = self::urutkanKelompokMapel($mapelPerKelompok);
            }
        }

        // Hanya diubah di memori (tidak disimpan) agar foto ikut tercetak.
        $siswaDokumen = $data['siswaItems'][0]['siswa'] ?? null;
        if ($siswaDokumen) {
            $siswaDokumen->foto = FotoSiswa::sebagaiDataUri($siswa->foto);
            foreach (array_keys(FotoSiswa::SLOTS) as $photoSlot) {
                $siswaDokumen->{$photoSlot} = FotoSiswa::sebagaiDataUri($siswa->{$photoSlot});
            }
        }

        $html = view('siswa-mobile.dokumen-lengkap', $data)->render();
        $html = preg_replace_callback(
            '/var\(--([\w-]+)\)/',
            static fn (array $cocok): string => self::VARIABEL_CSS[$cocok[1]] ?? '#000000',
            $html
        );

        return Pdf::loadHTML($html)->setPaper(self::KERTAS_F4);
    }

    public static function urutkanKelompokMapel(array $kelompokMapel, bool $sertakanKelompokKosong = false): array
    {
        $mapelByCategory = $sertakanKelompokKosong
            ? array_fill_keys(self::KELOMPOK_MAPEL, [])
            : [];

        foreach ($kelompokMapel as $namaKelompok => $daftarMapel) {
            $kategori = self::kategoriMapel((string) $namaKelompok);
            $mapelByCategory[$kategori] ??= [];
            foreach ($daftarMapel as $kode => $nama) {
                $mapelByCategory[$kategori][$kode] = $nama;
            }
        }

        $urut = [];
        foreach (self::KELOMPOK_MAPEL as $kelompok) {
            if (array_key_exists($kelompok, $mapelByCategory)) {
                $urut[$kelompok] = $mapelByCategory[$kelompok];
            }
        }

        return $urut;
    }

    private static function kategoriMapel(string $kelompok): string
    {
        $kelompok = mb_strtolower($kelompok);
        if (str_contains($kelompok, 'lokal')) {
            return self::KELOMPOK_MAPEL[2];
        }
        if (str_contains($kelompok, 'pilihan')) {
            return self::KELOMPOK_MAPEL[1];
        }

        return self::KELOMPOK_MAPEL[0];
    }
}

<?php

namespace App\Services;

use App\Models\SiswaBiodata;
use App\Models\SiswaRiwayatKelas;
use App\Support\Semester;
use Illuminate\Support\Facades\DB;

class RaporService
{
    private const KATEGORI = [
        'wajib' => 'I. Mata Pelajaran Wajib',
        'pilihan' => 'II. Mata Pelajaran Pilihan',
        'mulok' => 'III. Muatan Lokal',
    ];

    /**
     * Builds the canonical report data for one student and one school year.
     *
     * @param  array<int, string>  $semesterList
     * @return array<string, mixed>
     */
    public function susun(
        SiswaBiodata $siswa,
        SiswaRiwayatKelas $riwayat,
        array $semesterList = ['Ganjil', 'Genap']
    ): array {
        $kelas = $riwayat->kelas;
        $tingkat = strtoupper((string) (
            $kelas?->tingkat
            ?? Semester::tingkatDariNamaKelas($kelas?->nama ?? '')
            ?? ''
        ));
        $fase = match ($tingkat) {
            'X' => 'E',
            'XI', 'XII' => 'F',
            default => null,
        };
        $semesterList = array_values(array_filter(
            array_unique($semesterList),
            static fn (string $semester): bool => in_array($semester, ['Ganjil', 'Genap'], true)
        ));

        $groups = array_fill_keys(array_values(self::KATEGORI), []);
        $semesterData = [];
        foreach ($semesterList as $semester) {
            $semesterData[$semester] = [
                'kehadiran' => [
                    'sakit' => 0,
                    'izin' => 0,
                    'alpa' => 0,
                ],
                'kehadiran_tersedia' => false,
                'kokurikuler' => null,
                'ekskul' => [],
                'rata_rata' => null,
                'rata_rata_format' => '-',
                'belum_lengkap' => false,
            ];
        }

        $identity = [
            'nama' => $siswa->nama_lengkap,
            'nis' => $siswa->nomor_induk,
            'nisn' => $siswa->nisn,
            'tingkat' => $tingkat,
            'kelas' => $kelas?->nama,
            'tahun_ajaran' => $riwayat->tahunAjaran?->nama,
        ];

        if ($fase === null) {
            return $this->hasil($identity, $groups, $semesterData, []);
        }

        $assignments = DB::table('mapel_fase as phase_subject')
            ->join('sekolah_mapel as subject', 'subject.id', '=', 'phase_subject.mapel_id')
            ->leftJoin('siswa_mapel as enrollment', function ($join) use ($siswa, $riwayat): void {
                $join->on('enrollment.mapel_id', '=', 'phase_subject.mapel_id')
                    ->where('enrollment.siswa_id', '=', $siswa->id)
                    ->where('enrollment.tahun_ajaran_id', '=', $riwayat->tahun_ajaran_id);
            })
            ->where('phase_subject.fase', $fase)
            ->get([
                'phase_subject.mapel_id',
                'phase_subject.kategori',
                'phase_subject.urutan',
                'phase_subject.kktp',
                'enrollment.mapel_id as enrollment_mapel_id',
                'enrollment.diampu_ganjil',
                'enrollment.diampu_genap',
                'subject.kode',
                'subject.nama',
            ]);

        $scores = DB::table('siswa_nilai')
            ->where('riwayat_kelas_id', $riwayat->id)
            ->get(['mapel_id', 'semester', 'nilai_angka'])
            ->keyBy(static fn (object $score): string => $score->mapel_id.':'.$score->semester);

        $missingSubjects = [];
        $scoreTotals = array_fill_keys($semesterList, 0.0);
        $scoreCounts = array_fill_keys($semesterList, 0);

        $assignments = $assignments->sort(static function (object $left, object $right): int {
            $categoryOrder = array_flip(array_keys(self::KATEGORI));

            return (($categoryOrder[$left->kategori] ?? PHP_INT_MAX) <=> ($categoryOrder[$right->kategori] ?? PHP_INT_MAX))
                ?: ((int) $left->urutan <=> (int) $right->urutan)
                ?: strnatcasecmp($left->nama, $right->nama);
        });

        foreach ($assignments as $assignment) {
            $cells = [];
            foreach ($semesterList as $semester) {
                $score = $scores->get($assignment->mapel_id.':'.$semester);
                $hasEnrollment = $assignment->enrollment_mapel_id !== null;
                $isTaught = $hasEnrollment
                    ? (bool) $assignment->{'diampu_'.strtolower($semester)}
                    : $assignment->kategori !== 'pilihan';
                $cell = match (true) {
                    ! $isTaught => ['status' => 'tidak_diampu', 'tampilan' => 'X', 'nilai' => null],
                    $score !== null && is_numeric($score->nilai_angka) => [
                        'status' => 'nilai',
                        'tampilan' => rtrim(rtrim(number_format((float) $score->nilai_angka, 2, '.', ''), '0'), '.'),
                        'nilai' => (float) $score->nilai_angka,
                    ],
                    default => ['status' => 'belum_diinput', 'tampilan' => '', 'nilai' => null],
                };
                $cells[$semester] = $cell;

                if ($cell['status'] === 'belum_diinput') {
                    $missingSubjects[$assignment->mapel_id] = $assignment->nama;
                    $semesterData[$semester]['belum_lengkap'] = true;
                } elseif ($cell['status'] === 'nilai') {
                    $scoreTotals[$semester] += $cell['nilai'];
                    $scoreCounts[$semester]++;
                }
            }

            $category = self::KATEGORI[$assignment->kategori] ?? null;
            if ($category === null) {
                continue;
            }

            $groups[$category][] = [
                'id' => (int) $assignment->mapel_id,
                'kode' => $assignment->kode,
                'nama' => $assignment->nama,
                'kategori' => $assignment->kategori,
                'urutan' => (int) $assignment->urutan,
                'kktp' => (float) $assignment->kktp,
                'semester' => $cells,
            ];
        }

        foreach ($semesterList as $semester) {
            if ($scoreCounts[$semester] > 0) {
                $average = $scoreTotals[$semester] / $scoreCounts[$semester];
                $semesterData[$semester]['rata_rata'] = $average;
                $semesterData[$semester]['rata_rata_format'] = number_format($average, 2, ',', '.');
            }
        }

        $attendance = DB::table('siswa_kehadiran')
            ->where('riwayat_kelas_id', $riwayat->id)
            ->whereIn('semester', $semesterList)
            ->get()
            ->keyBy('semester');
        foreach ($semesterList as $semester) {
            $record = $attendance->get($semester);
            if ($record === null) {
                continue;
            }

            $semesterData[$semester]['kehadiran'] = [
                'sakit' => (int) $record->sakit,
                'izin' => (int) $record->izin,
                'alpa' => (int) $record->alpa,
            ];
            $semesterData[$semester]['kehadiran_tersedia'] = true;
            $semesterData[$semester]['kokurikuler'] = $record->kokurikuler;
        }

        $activities = DB::table('siswa_ekskul')
            ->where('riwayat_kelas_id', $riwayat->id)
            ->whereIn('semester', $semesterList)
            ->orderBy('nama_kegiatan')
            ->get();
        $ekskulList = [];
        foreach ($activities as $activity) {
            $semesterData[$activity->semester]['ekskul'][$activity->nama_kegiatan] = $activity->predikat;
            $ekskulList[$activity->nama_kegiatan] ??= [
                'nama' => $activity->nama_kegiatan,
                'nilai' => array_fill_keys($semesterList, '-'),
            ];
            $ekskulList[$activity->nama_kegiatan]['nilai'][$activity->semester] = $activity->predikat ?: 'B';
        }

        $warnings = [];
        if (in_array($tingkat, ['XI', 'XII'], true)
            && ! $assignments->contains(static fn (object $assignment): bool => $assignment->kategori === 'pilihan'
                && ((bool) $assignment->diampu_ganjil || (bool) $assignment->diampu_genap))) {
            $warnings[] = 'Siswa belum memilih mapel pilihan pada kelas '.$tingkat.'.';
        }

        $warnings = [...$warnings, ...$this->tahunAjaranWarnings($siswa, $tingkat, $riwayat)];
        $ganjil = $semesterData['Ganjil']['kehadiran'] ?? null;
        $genap = $semesterData['Genap']['kehadiran'] ?? null;
        if ($ganjil !== null && $genap !== null && $ganjil === $genap
            && DB::table('siswa_kehadiran')->where('riwayat_kelas_id', $riwayat->id)->whereIn('semester', ['Ganjil', 'Genap'])->count() === 2) {
            $warnings[] = 'Data absensi semester 1 dan semester 2 sama persis; mohon periksa kembali.';
        }

        return $this->hasil(
            $identity,
            $groups,
            $semesterData,
            array_values($missingSubjects),
            array_values($ekskulList),
            $warnings
        );
    }

    /**
     * @return array<int, string>
     */
    private function tahunAjaranWarnings(SiswaBiodata $siswa, string $tingkat, SiswaRiwayatKelas $riwayat): array
    {
        $initialGrade = match (strtoupper(trim((string) $siswa->kelas_diterima))) {
            '10', 'X' => 0,
            '11', 'XI' => 1,
            '12', 'XII' => 2,
            default => null,
        };
        if ($initialGrade === null
            || ! preg_match('/^(\d{4})/', (string) $siswa->tanggal_diterima, $admissionYear)
            || ! preg_match('/^(\d{4})\/\d{4}$/', (string) $riwayat->tahunAjaran?->nama, $academicYear)) {
            return [];
        }

        $currentGrade = array_search($tingkat, ['X', 'XI', 'XII'], true);
        $expectedYear = (int) $admissionYear[1] + max(0, (int) $currentGrade - $initialGrade);
        if ((int) $academicYear[1] === $expectedYear) {
            return [];
        }

        return [
            "Tahun ajaran {$riwayat->tahunAjaran?->nama} tidak sesuai dengan angkatan/kelas yang tercatat (perkiraan {$expectedYear}/".($expectedYear + 1).').',
        ];
    }

    /**
     * @param  array<string, mixed>  $identity
     * @param  array<string, array<int, array<string, mixed>>>  $groups
     * @param  array<string, array<string, mixed>>  $semesterData
     * @param  array<int, string>  $missingSubjects
     * @param  array<int, array<string, mixed>>  $ekskulList
     * @param  array<int, string>  $warnings
     * @return array<string, mixed>
     */
    private function hasil(
        array $identity,
        array $groups,
        array $semesterData,
        array $missingSubjects,
        array $ekskulList = [],
        array $warnings = []
    ): array {
        return [
            'identitas' => $identity,
            'kelompok_mapel' => $groups,
            'semester' => $semesterData,
            'ekskul' => $ekskulList,
            'peringatan' => $warnings,
            'jumlah_mapel_belum_diinput' => count($missingSubjects),
            'daftar_mapel_belum_diinput' => $missingSubjects,
            'ada_nilai_belum_lengkap' => $missingSubjects !== [],
        ];
    }
}

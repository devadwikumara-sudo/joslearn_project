<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\CatatanAktivitas;
use App\Models\Guru\GuruBiodata;
use App\Models\SekolahKelas;
use App\Models\SekolahTahunAjaran;
use App\Models\SiswaBiodata;
use App\Models\SiswaRiwayatKelas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardAdminController extends Controller
{
    public function index(): View
    {
        $taAktifObj = SekolahTahunAjaran::query()
            ->where('sedang_berjalan', true)
            ->first()
            ?? SekolahTahunAjaran::query()->latest('id')->first();
        $taAktif = $taAktifObj?->nama ?? 'Belum ada tahun ajaran';
        $tahunAjaranId = (int) ($taAktifObj?->id ?? 0);
        $adaTahunAjaranBerjalan = (bool) ($taAktifObj?->sedang_berjalan ?? false);

        $activeStudentIdsQuery = SiswaBiodata::query()
            ->aktif($tahunAjaranId)
            ->whereHas('riwayatKelas', function (Builder $query) use ($tahunAjaranId): void {
                $query->where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('status', 'Aktif');
            })
            ->select('siswa_biodata.id');

        $latestHistoryIdsQuery = DB::table('siswa_riwayat_kelas')
            ->selectRaw('MAX(id) AS latest_id')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('status', 'Aktif')
            ->whereNull('deleted_at')
            ->groupBy('siswa_id');

        $latestActiveHistoriesQuery = DB::table('siswa_riwayat_kelas AS riwayat')
            ->joinSub($latestHistoryIdsQuery, 'latest_history', function (JoinClause $join): void {
                $join->on('latest_history.latest_id', '=', 'riwayat.id');
            })
            ->joinSub($activeStudentIdsQuery, 'active_students', function (JoinClause $join): void {
                $join->on('active_students.id', '=', 'riwayat.siswa_id');
            });

        $requiredCols = [
            'nisn' => 'NISN',
            'nomor_induk' => 'NIS',
            'nik' => 'NIK',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'jenis_kelamin' => 'Jenis Kelamin',
            'agama' => 'Agama',
            'nama_ayah' => 'Nama Ayah',
            'nama_ibu' => 'Nama Ibu',
            'alamat_jalan' => 'Alamat',
            'nomor_telepon' => 'No. HP',
        ];
        $genderExpression = "UPPER(TRIM(COALESCE(siswa.jenis_kelamin, '')))";
        $missingExpressions = [];
        foreach (array_keys($requiredCols) as $column) {
            $columnExpression = $column === 'nomor_telepon' ? 'NULL' : "siswa.{$column}";
            $missingExpressions[] = "CASE WHEN TRIM(COALESCE({$columnExpression}, '')) IN ('', '-') THEN 1 ELSE 0 END";
        }
        $missingFieldsExpression = implode(' + ', $missingExpressions);

        $kelasStats = (clone $latestActiveHistoriesQuery)
            ->join('siswa_biodata AS siswa', 'siswa.id', '=', 'riwayat.siswa_id')
            ->leftJoin('sekolah_kelas AS kelas', 'kelas.id', '=', 'riwayat.kelas_id')
            ->select('riwayat.kelas_id', 'kelas.nama AS kelas_nama')
            ->selectRaw('COUNT(DISTINCT riwayat.siswa_id) AS total')
            ->selectRaw("SUM(CASE WHEN {$genderExpression} = 'L' OR {$genderExpression} LIKE 'LAKI%' THEN 1 ELSE 0 END) AS jumlah_l")
            ->selectRaw("SUM(CASE WHEN {$genderExpression} = 'P' OR {$genderExpression} LIKE 'PEREMPUAN%' THEN 1 ELSE 0 END) AS jumlah_p")
            ->selectRaw("SUM({$missingFieldsExpression}) AS missing_fields")
            ->groupBy('riwayat.kelas_id', 'kelas.nama')
            ->get()
            ->keyBy('kelas_id');

        $totalSiswaAktif = (int) $kelasStats->sum('total');
        $totalLaki = (int) $kelasStats->sum('jumlah_l');
        $totalPerempuan = (int) $kelasStats->sum('jumlah_p');
        $totalFields = $totalSiswaAktif * count($requiredCols);
        $missingFieldsCount = (int) $kelasStats->sum('missing_fields');

        $totalGuru = GuruBiodata::query()
            ->where(function (Builder $query) use ($tahunAjaranId): void {
                $query->whereHas('mengajar', function (Builder $assignmentQuery) use ($tahunAjaranId): void {
                    $assignmentQuery->where('tahun_ajaran_id', $tahunAjaranId);
                })->orWhereHas('waliKelas', function (Builder $assignmentQuery) use ($tahunAjaranId): void {
                    $assignmentQuery->where('tahun_ajaran_id', $tahunAjaranId);
                });
            })
            ->count();
        $totalAlumni = SiswaBiodata::graduated()->count();
        $totalSampah = DB::table('siswa_biodata')->whereNotNull('deleted_at')->count()
            + DB::table('guru_biodata')->whereNotNull('deleted_at')->count();
        $totalMutasi = SiswaRiwayatKelas::query()
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('status', ['Pindah keluar', 'Keluar', 'Pindah', 'Meninggal dunia'])
            ->count();

        $studentColumns = ['siswa.id', 'siswa.nama_lengkap', 'kelas.nama AS kelas_nama'];
        foreach (array_keys($requiredCols) as $column) {
            if ($column !== 'nomor_telepon') {
                $studentColumns[] = "siswa.{$column}";
            }
        }

        $studentsNeedingCompletion = (clone $latestActiveHistoriesQuery)
            ->join('siswa_biodata AS siswa', 'siswa.id', '=', 'riwayat.siswa_id')
            ->leftJoin('sekolah_kelas AS kelas', 'kelas.id', '=', 'riwayat.kelas_id')
            ->select($studentColumns)
            ->selectRaw("{$missingFieldsExpression} AS missing_fields_count")
            ->whereRaw("({$missingFieldsExpression}) > 0")
            ->orderByDesc('missing_fields_count')
            ->orderBy('siswa.id')
            ->limit(6)
            ->get();

        $perluDilengkapi = $studentsNeedingCompletion->map(function (object $student) use ($requiredCols): array {
            $missing = [];
            foreach ($requiredCols as $column => $label) {
                $value = $column === 'nomor_telepon' ? null : $student->{$column};
                $value = trim((string) ($value ?? ''));
                if ($value === '' || $value === '-') {
                    $missing[] = $label;
                }
            }

            return [
                'id' => (int) $student->id,
                'nama' => $student->nama_lengkap ?? 'Tanpa Nama',
                'kelas' => $student->kelas_nama ?? '-',
                'missing' => $missing,
            ];
        })->all();

        $persenLengkap = $totalFields > 0
            ? max(0, min(100, round((1 - ($missingFieldsCount / $totalFields)) * 100)))
            : 100;

        $allKelas = SekolahKelas::query()->orderBy('nama')->pluck('nama')->toArray();
        if ($allKelas === []) {
            $allKelas = $kelasStats->pluck('kelas_nama')->filter()->unique()->values()->toArray();
        }
        sort($allKelas);
        $kelasIds = SekolahKelas::query()->pluck('id', 'nama')->toArray();
        $angkatanX = 0;
        $angkatanXI = 0;
        $angkatanXII = 0;
        $komposisiKelas = [];

        foreach ($allKelas as $namaKelas) {
            $kelasId = $kelasIds[$namaKelas] ?? null;
            if ($kelasId === null) {
                continue;
            }

            $stat = $kelasStats->get($kelasId);
            $jumlahSiswa = (int) ($stat->total ?? 0);
            $jumlahLaki = (int) ($stat->jumlah_l ?? 0);
            $jumlahPerempuan = (int) ($stat->jumlah_p ?? 0);
            $jumlahFieldKurang = (int) ($stat->missing_fields ?? 0);
            $kelasTotalFields = $jumlahSiswa * count($requiredCols);
            $persentaseKelasLengkap = $kelasTotalFields > 0
                ? round((1 - ($jumlahFieldKurang / $kelasTotalFields)) * 100)
                : 100;

            if (preg_match('/^(XII|XI|X)\\b/i', $namaKelas, $tingkatMatch) === 1) {
                match (strtoupper($tingkatMatch[1])) {
                    'X' => $angkatanX += $jumlahSiswa,
                    'XI' => $angkatanXI += $jumlahSiswa,
                    'XII' => $angkatanXII += $jumlahSiswa,
                };
            }

            $komposisiKelas[] = [
                'kelas' => $namaKelas,
                'l' => $jumlahLaki,
                'p' => $jumlahPerempuan,
                'total' => $jumlahSiswa,
                'persen' => $persentaseKelasLengkap,
            ];
        }

        $alumniPerTahun = DB::table('siswa_riwayat_kelas as riwayat')
            ->join('sekolah_tahun_ajaran as tahun', 'tahun.id', '=', 'riwayat.tahun_ajaran_id')
            ->whereNull('riwayat.deleted_at')
            ->where('riwayat.status', 'Lulus')
            ->selectRaw('SUBSTR(tahun.nama, -4) as thn, COUNT(DISTINCT riwayat.siswa_id) as total')
            ->groupBy('thn')
            ->orderByDesc('thn')
            ->pluck('total', 'thn')
            ->toArray();

        $aktivitasTerbaru = CatatanAktivitas::query()->latest('id')->take(5)->get();

        return view('admin.dashboard', compact(
            'taAktif',
            'adaTahunAjaranBerjalan',
            'totalSiswaAktif',
            'totalGuru',
            'totalAlumni',
            'totalSampah',
            'totalLaki',
            'totalPerempuan',
            'totalMutasi',
            'persenLengkap',
            'komposisiKelas',
            'perluDilengkapi',
            'angkatanX',
            'angkatanXI',
            'angkatanXII',
            'alumniPerTahun',
            'aktivitasTerbaru'
        ));
    }
}

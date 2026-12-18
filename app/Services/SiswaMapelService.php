<?php

namespace App\Services;

use App\Models\MapelFase;
use App\Models\SiswaMapel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SiswaMapelService
{
    public function faseUntukTingkat(string $tingkat): string
    {
        return match (strtoupper($tingkat)) {
            'X' => 'E',
            'XI', 'XII' => 'F',
            default => throw ValidationException::withMessages([
                'tingkat' => 'Tingkat kelas harus X, XI, atau XII.',
            ]),
        };
    }

    /**
     * @return Collection<int, MapelFase>
     */
    public function pilihan(): Collection
    {
        return MapelFase::query()
            ->with('mapel:id,kode,nama')
            ->where('fase', 'F')
            ->where('kategori', 'pilihan')
            ->orderBy('urutan')
            ->get();
    }

    /**
     * Enrolls required and local subjects; elective subjects are added only when selected.
     *
     * @param  array<int, int>  $pilihanMapelIds
     */
    public function inisialisasi(int $siswaId, string $tingkat, int $tahunAjaranId, array $pilihanMapelIds = []): void
    {
        $fase = $this->faseUntukTingkat($tingkat);
        $pilihanMapelIds = $this->validasiPilihan($fase, $pilihanMapelIds);
        $subjects = MapelFase::query()
            ->where('fase', $fase)
            ->where(function ($query) use ($pilihanMapelIds): void {
                $query->whereIn('kategori', ['wajib', 'mulok']);
                if ($pilihanMapelIds !== []) {
                    $query->orWhereIn('mapel_id', $pilihanMapelIds);
                }
            })
            ->get(['mapel_id']);

        $rows = $subjects->map(static fn (MapelFase $subject): array => [
            'siswa_id' => $siswaId,
            'mapel_id' => $subject->mapel_id,
            'tahun_ajaran_id' => $tahunAjaranId,
            'diampu_ganjil' => true,
            'diampu_genap' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        if ($rows !== []) {
            DB::table('siswa_mapel')->upsert(
                $rows,
                ['siswa_id', 'mapel_id', 'tahun_ajaran_id'],
                ['diampu_ganjil', 'diampu_genap', 'updated_at']
            );
        }
    }

    /**
     * Stores an XI student's elective choices without removing rows that have grade history.
     *
     * @param  array<int, int>  $pilihanMapelIds
     */
    public function simpanPilihan(
        int $siswaId,
        int $tahunAjaranId,
        array $pilihanMapelIds,
        string $tingkat = 'XI'
    ): void {
        if (! in_array(strtoupper($tingkat), ['XI', 'XII'], true)) {
            throw ValidationException::withMessages([
                'tingkat' => 'Mapel pilihan hanya dapat diatur untuk kelas XI atau XII.',
            ]);
        }
        $tingkat = strtoupper($tingkat);

        $pilihanMapelIds = array_values(array_unique(array_map('intval', $pilihanMapelIds)));
        $pilihanMapelIds = $this->validasiPilihan('F', $pilihanMapelIds);
        $existing = SiswaMapel::query()
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->whereHas('mapel', fn ($query) => $query->whereHas('fase', fn ($phaseQuery) => $phaseQuery
                ->where('fase', 'F')->where('kategori', 'pilihan')))
            ->get();

        $removingMapelIds = $existing->pluck('mapel_id')
            ->diff($pilihanMapelIds)
            ->all();
        if ($removingMapelIds !== [] && DB::table('siswa_nilai')
            ->join('siswa_riwayat_kelas', 'siswa_riwayat_kelas.id', '=', 'siswa_nilai.riwayat_kelas_id')
            ->where('siswa_riwayat_kelas.siswa_id', $siswaId)
            ->where('siswa_riwayat_kelas.tahun_ajaran_id', $tahunAjaranId)
            ->whereIn('siswa_nilai.mapel_id', $removingMapelIds)
            ->exists()) {
            throw ValidationException::withMessages([
                'mapel_pilihan' => 'Pilihan mapel yang sudah memiliki nilai tidak dapat dihapus.',
            ]);
        }

        DB::transaction(function () use ($existing, $pilihanMapelIds, $siswaId, $tahunAjaranId, $tingkat): void {
            foreach ($existing as $assignment) {
                if (! in_array((int) $assignment->mapel_id, $pilihanMapelIds, true)) {
                    $assignment->update([
                        'diampu_ganjil' => false,
                        'diampu_genap' => false,
                    ]);
                }
            }

            $this->inisialisasi(
                $siswaId,
                $tingkat,
                $tahunAjaranId,
                $pilihanMapelIds
            );
        });
    }

    public function salinKeTahunBerikutnya(int $siswaId, int $tahunAsalId, int $tahunTujuanId): void
    {
        $sourceAssignments = DB::table('siswa_mapel')
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $tahunAsalId)
            ->orderBy('id')
            ->get(['mapel_id', 'diampu_ganjil', 'diampu_genap'])
            ->all();
        $sourceMapelIds = array_map(
            static fn (object $assignment): int => (int) $assignment->mapel_id,
            $sourceAssignments
        );
        $targetAssignments = DB::table('siswa_mapel')
            ->where('siswa_id', $siswaId)
            ->where('tahun_ajaran_id', $tahunTujuanId)
            ->when($sourceMapelIds !== [], fn ($query) => $query->whereNotIn('mapel_id', $sourceMapelIds))
            ->when($sourceMapelIds === [], fn ($query) => $query)
            ->get(['mapel_id']);
        $extraMapelIds = $targetAssignments->pluck('mapel_id')->all();
        if ($extraMapelIds !== [] && DB::table('siswa_nilai')
            ->join('siswa_riwayat_kelas', 'siswa_riwayat_kelas.id', '=', 'siswa_nilai.riwayat_kelas_id')
            ->where('siswa_riwayat_kelas.siswa_id', $siswaId)
            ->where('siswa_riwayat_kelas.tahun_ajaran_id', $tahunTujuanId)
            ->whereIn('siswa_nilai.mapel_id', $extraMapelIds)
            ->exists()) {
            throw ValidationException::withMessages([
                'mapel_pilihan' => 'Pilihan mapel pada tahun tujuan yang sudah memiliki nilai perlu ditinjau sebelum menyalin pilihan XI.',
            ]);
        }

        if ($extraMapelIds !== []) {
            DB::table('siswa_mapel')
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $tahunTujuanId)
                ->whereIn('mapel_id', $extraMapelIds)
                ->update([
                    'diampu_ganjil' => false,
                    'diampu_genap' => false,
                    'updated_at' => now(),
                ]);
        }

        $rows = array_map(static fn (object $assignment): array => [
            'siswa_id' => $siswaId,
            'mapel_id' => $assignment->mapel_id,
            'tahun_ajaran_id' => $tahunTujuanId,
            'diampu_ganjil' => $assignment->diampu_ganjil,
            'diampu_genap' => $assignment->diampu_genap,
            'created_at' => now(),
            'updated_at' => now(),
        ], $sourceAssignments);

        if ($rows !== []) {
            DB::table('siswa_mapel')->upsert(
                $rows,
                ['siswa_id', 'mapel_id', 'tahun_ajaran_id'],
                ['diampu_ganjil', 'diampu_genap', 'updated_at']
            );
        }
    }

    /**
     * @param  array<int, int>  $mapelIds
     * @return array<int, int>
     */
    private function validasiPilihan(string $fase, array $mapelIds): array
    {
        $mapelIds = array_values(array_unique(array_map('intval', $mapelIds)));
        if ($fase !== 'F' && $mapelIds !== []) {
            throw ValidationException::withMessages([
                'mapel_pilihan' => 'Mapel pilihan hanya tersedia untuk Fase F.',
            ]);
        }

        $validIds = MapelFase::query()
            ->where('fase', $fase)
            ->where('kategori', 'pilihan')
            ->whereIn('mapel_id', $mapelIds)
            ->pluck('mapel_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (count($validIds) !== count($mapelIds)) {
            throw ValidationException::withMessages([
                'mapel_pilihan' => 'Salah satu mapel pilihan tidak tersedia pada fase ini.',
            ]);
        }

        return $mapelIds;
    }
}

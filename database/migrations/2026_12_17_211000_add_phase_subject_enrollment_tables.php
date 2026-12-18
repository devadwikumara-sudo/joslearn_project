<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mapel_fase', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('mapel_id');
            $table->enum('fase', ['E', 'F']);
            $table->enum('kategori', ['wajib', 'pilihan', 'mulok']);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->decimal('kktp', 5, 2)->default(75);
            $table->unique(['mapel_id', 'fase']);
            $table->foreign('mapel_id')->references('id')->on('sekolah_mapel')->cascadeOnDelete();
        });

        Schema::create('siswa_mapel', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('siswa_id');
            $table->unsignedInteger('mapel_id');
            $table->unsignedInteger('tahun_ajaran_id');
            $table->boolean('diampu_ganjil')->default(false);
            $table->boolean('diampu_genap')->default(false);
            $table->timestamps();
            $table->unique(['siswa_id', 'mapel_id', 'tahun_ajaran_id'], 'siswa_mapel_siswa_mapel_tahun_unique');
            $table->index(['tahun_ajaran_id', 'siswa_id']);
            $table->foreign('siswa_id')->references('id')->on('siswa_biodata')->cascadeOnDelete();
            $table->foreign('mapel_id')->references('id')->on('sekolah_mapel')->restrictOnDelete();
            $table->foreign('tahun_ajaran_id')->references('id')->on('sekolah_tahun_ajaran')->cascadeOnDelete();
        });

        $this->migratePhaseSubjects();
        $this->migrateStudentSubjects();
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa_mapel');
        Schema::dropIfExists('mapel_fase');
    }

    private function migratePhaseSubjects(): void
    {
        $phaseSubjects = [];
        $curriculumRows = DB::table('sekolah_mapel_per_tingkat')
            ->orderBy('urutan')
            ->get(['tingkat', 'mapel_id', 'kelompok_mapel', 'urutan']);

        $curriculumRows = $curriculumRows->sortBy(
            static fn (object $row): int => match ($row->tingkat) {
                'XI' => 0,
                'XII' => 1,
                default => 2,
            }
        );
        foreach ($curriculumRows as $row) {
            $phase = $row->tingkat === 'X' ? 'E' : 'F';
            $key = $phase.':'.$row->mapel_id;
            $candidate = [
                'mapel_id' => $row->mapel_id,
                'fase' => $phase,
                'kategori' => $this->kategori($row->kelompok_mapel),
                'urutan' => $row->urutan,
                'kktp' => 75,
            ];

            if (! isset($phaseSubjects[$key]) || $row->tingkat === 'XI') {
                $phaseSubjects[$key] = $candidate;
            }
        }

        if ($phaseSubjects !== []) {
            DB::table('mapel_fase')->insert(array_values($phaseSubjects));
        }
    }

    private function migrateStudentSubjects(): void
    {
        $timestamp = now();
        $histories = DB::table('siswa_riwayat_kelas as riwayat')
            ->join('sekolah_kelas as kelas', 'kelas.id', '=', 'riwayat.kelas_id')
            ->whereNull('riwayat.deleted_at')
            ->get([
                'riwayat.siswa_id',
                'riwayat.tahun_ajaran_id',
                'kelas.tingkat',
            ]);

        $requiredSubjects = DB::table('mapel_fase')
            ->whereIn('kategori', ['wajib', 'mulok'])
            ->get(['fase', 'mapel_id']);
        $assignments = [];

        foreach ($histories as $history) {
            $phase = $history->tingkat === 'X' ? 'E' : 'F';
            foreach ($requiredSubjects->where('fase', $phase) as $subject) {
                $assignments[] = [
                    'siswa_id' => $history->siswa_id,
                    'mapel_id' => $subject->mapel_id,
                    'tahun_ajaran_id' => $history->tahun_ajaran_id,
                    'diampu_ganjil' => true,
                    'diampu_genap' => true,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }
        }

        $grades = DB::table('siswa_nilai as nilai')
            ->join('siswa_riwayat_kelas as riwayat', 'riwayat.id', '=', 'nilai.riwayat_kelas_id')
            ->select([
                'riwayat.siswa_id',
                'riwayat.tahun_ajaran_id',
                'nilai.mapel_id',
            ])
            ->selectRaw("MAX(CASE WHEN nilai.semester = 'Ganjil' THEN 1 ELSE 0 END) AS diampu_ganjil")
            ->selectRaw("MAX(CASE WHEN nilai.semester = 'Genap' THEN 1 ELSE 0 END) AS diampu_genap")
            ->groupBy('riwayat.siswa_id', 'riwayat.tahun_ajaran_id', 'nilai.mapel_id')
            ->get();

        $assignmentsByStudentSubjectYear = [];
        foreach ($assignments as $assignment) {
            $key = $assignment['siswa_id'].':'.$assignment['mapel_id'].':'.$assignment['tahun_ajaran_id'];
            $assignmentsByStudentSubjectYear[$key] = $assignment;
        }

        foreach ($grades as $grade) {
            $key = $grade->siswa_id.':'.$grade->mapel_id.':'.$grade->tahun_ajaran_id;
            $assignmentsByStudentSubjectYear[$key] ??= [
                'siswa_id' => $grade->siswa_id,
                'mapel_id' => $grade->mapel_id,
                'tahun_ajaran_id' => $grade->tahun_ajaran_id,
                'diampu_ganjil' => false,
                'diampu_genap' => false,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
            $assignmentsByStudentSubjectYear[$key]['diampu_ganjil'] = (bool) (
                $assignmentsByStudentSubjectYear[$key]['diampu_ganjil'] || $grade->diampu_ganjil
            );
            $assignmentsByStudentSubjectYear[$key]['diampu_genap'] = (bool) (
                $assignmentsByStudentSubjectYear[$key]['diampu_genap'] || $grade->diampu_genap
            );
        }

        foreach (array_chunk(array_values($assignmentsByStudentSubjectYear), 500) as $chunk) {
            DB::table('siswa_mapel')->upsert(
                $chunk,
                ['siswa_id', 'mapel_id', 'tahun_ajaran_id'],
                ['diampu_ganjil', 'diampu_genap', 'updated_at']
            );
        }
    }

    private function kategori(string $kelompok): string
    {
        $normalized = mb_strtolower($kelompok);

        if (str_contains($normalized, 'lokal')) {
            return 'mulok';
        }

        return str_contains($normalized, 'pilihan') ? 'pilihan' : 'wajib';
    }
};

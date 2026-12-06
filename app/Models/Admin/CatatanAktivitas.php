<?php

namespace App\Models\Admin;

use App\Models\Auth\Pengguna;
use App\Models\SekolahMapel;
use App\Models\SiswaRiwayatKelas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use JsonException;

class CatatanAktivitas extends Model
{
    protected $table = 'catatan_aktivitas';

    protected $guarded = ['id'];

    const UPDATED_AT = null;

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function getKeteranganRapiAttribute(): string
    {
        $keterangan = (string) ($this->attributes['keterangan'] ?? '');

        if (preg_match('/^Siswa #(\d+); riwayat #\d+ ditambahkan untuk kelas (.+)$/u', $keterangan, $historyMatch) === 1) {
            return 'Menambahkan riwayat kelas: '.$historyMatch[2].' (Siswa #'.$historyMatch[1].')';
        }

        if (preg_match(
            '/^Siswa #(\d+); baris (siswa_nilai|siswa_kehadiran|siswa_ekskul) #\d+(?: \(bagian \d+\/\d+\))?: (.*)$/s',
            $keterangan,
            $matches
        ) !== 1) {
            return $keterangan;
        }

        try {
            $payload = json_decode($matches[3], true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $keterangan;
        }

        if (! is_array($payload)
            || ! array_key_exists('sebelum', $payload)
            || ! array_key_exists('sesudah', $payload)
            || (! is_array($payload['sebelum']) && $payload['sebelum'] !== null)
            || (! is_array($payload['sesudah']) && $payload['sesudah'] !== null)) {
            return $keterangan;
        }

        $formatted = $this->formatAcademicRecord(
            $matches[2],
            (int) $matches[1],
            $payload['sebelum'],
            $payload['sesudah']
        );

        return $formatted ?? $keterangan;
    }

    public function scopeForAdminLog(Builder $query, string $lf, string $lq): Builder
    {
        if ($lf !== '') {
            $query->where(static function (Builder $query) use ($lf): void {
                $query->where('peran', $lf)
                    ->orWhereHas('pengguna', static function (Builder $query) use ($lf): void {
                        $query->where('username', $lf);
                    });
            });
        }

        if ($lq !== '') {
            $query->where(static function (Builder $query) use ($lq): void {
                $query->where('aksi', 'like', "%{$lq}%")
                    ->orWhere('keterangan', 'like', "%{$lq}%");
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function formatAcademicRecord(string $table, int $studentId, ?array $before, ?array $after): ?string
    {
        $record = $after ?? $before;

        if ($record === null) {
            return null;
        }

        if ($before === null || $after === null) {
            return $this->formatAddedOrDeletedRecord($table, $studentId, $record, $before === null);
        }

        $fieldOrder = match ($table) {
            'siswa_nilai' => ['mapel_id', 'semester', 'nilai_angka', 'riwayat_kelas_id'],
            'siswa_kehadiran' => ['semester', 'sakit', 'izin', 'alpa', 'kokurikuler', 'riwayat_kelas_id'],
            'siswa_ekskul' => ['nama_kegiatan', 'semester', 'predikat', 'riwayat_kelas_id'],
            default => [],
        };
        $changes = [];

        foreach ($fieldOrder as $field) {
            $beforeValue = $before[$field] ?? null;
            $afterValue = $after[$field] ?? null;

            if ($this->sameValue($beforeValue, $afterValue)) {
                continue;
            }

            $changes[$field] = $this->fieldLabel($field).' dari '
                .$this->displayFieldValue($field, $beforeValue).' menjadi '
                .$this->displayFieldValue($field, $afterValue);
        }

        if ($changes === []) {
            return null;
        }

        if ($table === 'siswa_nilai'
            && array_keys($changes) === ['nilai_angka']
            && $this->sameValue($before['mapel_id'] ?? null, $after['mapel_id'] ?? null)) {
            return 'Mengubah nilai '.$this->mapelName($before['mapel_id'] ?? null)
                .' dari '.$this->displayFieldValue('nilai_angka', $before['nilai_angka'] ?? null)
                .' menjadi '.$this->displayFieldValue('nilai_angka', $after['nilai_angka'] ?? null);
        }

        $recordName = match ($table) {
            'siswa_nilai' => 'nilai',
            'siswa_kehadiran' => 'kehadiran',
            'siswa_ekskul' => 'ekstrakurikuler',
            default => 'data akademik',
        };

        return 'Mengubah '.$recordName.': '.implode(', ', $changes).' (Siswa #'.$studentId.')';
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function formatAddedOrDeletedRecord(string $table, int $studentId, array $record, bool $isAdded): ?string
    {
        $verb = $isAdded ? 'Menambahkan' : 'Menghapus';

        if ($table === 'siswa_nilai') {
            return $verb.' nilai: '.$this->mapelName($record['mapel_id'] ?? null)
                .', semester '.$this->displayFieldValue('semester', $record['semester'] ?? null)
                .', nilai '.$this->displayFieldValue('nilai_angka', $record['nilai_angka'] ?? null)
                .' (Siswa #'.$studentId.', kelas '.$this->kelasName($record['riwayat_kelas_id'] ?? null).')';
        }

        if ($table === 'siswa_kehadiran') {
            $details = [];

            foreach (['sakit', 'izin', 'alpa', 'kokurikuler'] as $field) {
                if (array_key_exists($field, $record)) {
                    $details[] = $this->fieldLabel($field).' '.$this->displayFieldValue($field, $record[$field]);
                }
            }

            return $verb.' kehadiran semester '.$this->displayFieldValue('semester', $record['semester'] ?? null)
                .': '.implode(', ', $details).' (Siswa #'.$studentId.')';
        }

        if ($table === 'siswa_ekskul') {
            $details = [];

            foreach (['nama_kegiatan', 'predikat'] as $field) {
                if (array_key_exists($field, $record)) {
                    $details[] = $this->fieldLabel($field).' '.$this->displayFieldValue($field, $record[$field]);
                }
            }

            return $verb.' ekstrakurikuler: '.implode(', ', $details)
                .', semester '.$this->displayFieldValue('semester', $record['semester'] ?? null)
                .' (Siswa #'.$studentId.')';
        }

        return null;
    }

    private function displayFieldValue(string $field, mixed $value): string
    {
        if ($field === 'mapel_id') {
            return $this->mapelName($value);
        }

        if ($field === 'riwayat_kelas_id') {
            return $this->kelasName($value);
        }

        if ($value === null) {
            return '—';
        }

        $text = (string) $value;

        return $field === 'kokurikuler' ? '"'.str_replace('"', '\\"', $text).'"' : $text;
    }

    private function fieldLabel(string $field): string
    {
        return match ($field) {
            'mapel_id' => 'mata pelajaran',
            'semester' => 'semester',
            'nilai_angka' => 'nilai',
            'riwayat_kelas_id' => 'kelas',
            'nama_kegiatan' => 'kegiatan',
            default => $field,
        };
    }

    private function mapelName(mixed $id): string
    {
        $lookupId = $this->lookupId($id);

        if ($lookupId === null) {
            return '(data dihapus)';
        }

        $mapelNames = $this->formatterLookup(
            'mapel_names',
            static fn (): array => SekolahMapel::query()->pluck('nama', 'id')->all()
        );

        return $mapelNames[$lookupId] ?? '(data dihapus)';
    }

    private function kelasName(mixed $historyId): string
    {
        $lookupId = $this->lookupId($historyId);

        if ($lookupId === null) {
            return '(data dihapus)';
        }

        $kelasNames = $this->formatterLookup('kelas_names', static function (): array {
            $names = [];

            foreach (SiswaRiwayatKelas::query()->with('kelas:id,nama')->get(['id', 'kelas_id']) as $history) {
                $names[$history->id] = $history->kelas?->nama;
            }

            return $names;
        });

        return $kelasNames[$lookupId] ?? '(data dihapus)';
    }

    /**
     * @param  callable(): array  $resolver
     * @return array<mixed>
     */
    private function formatterLookup(string $key, callable $resolver): array
    {
        $request = request();
        $cacheKey = self::class.'.'.$key;

        if (! $request->attributes->has($cacheKey)) {
            $request->attributes->set($cacheKey, $resolver());
        }

        return $request->attributes->get($cacheKey, []);
    }

    private function lookupId(mixed $id): ?int
    {
        if (is_int($id)) {
            return $id;
        }

        if (is_string($id) && preg_match('/^\d+$/D', $id) === 1) {
            return (int) $id;
        }

        return null;
    }

    private function sameValue(mixed $left, mixed $right): bool
    {
        if ($left === $right) {
            return true;
        }

        return is_scalar($left) && is_scalar($right) && (string) $left === (string) $right;
    }
}

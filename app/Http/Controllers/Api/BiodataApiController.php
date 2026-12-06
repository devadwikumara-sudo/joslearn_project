<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiswaBiodata;
use App\Models\SiswaRiwayatKelas;
use App\Services\DokumenSiswaPdf;
use App\Support\FotoSiswa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Layar Biodata (hanya lihat) dan Unduh PDF.
 */
class BiodataApiController extends Controller
{
    private const JENIS_UNDUH = ['bio', 'nilai', 'hadir', 'ekskul', 'all'];

    /**
     * GET /api/v1/biodata
     */
    public function show(Request $request): JsonResponse
    {
        $siswa = $request->user()->siswa;

        if (! $siswa) {
            return response()->json(['pesan' => 'Data siswa tidak ditemukan.'], 404);
        }

        return response()->json(['data' => self::ringkasanBiodata($siswa)]);
    }

    /**
     * GET /api/v1/unduh/{jenis}?ta=&semester=
     * jenis: bio | nilai | hadir | ekskul | all
     * Jenis all juga menerima filter halaman web: bio, nilai, hadir, ekskul,
     * naik, slots[], sem, kelas_filter, ta, dan hide_empty.
     * Mengembalikan file PDF (Flutter menyimpan / membukanya). Isinya sama dengan
     * cetak PDF di web (lihat App\Services\DokumenSiswaPdf), dibatasi pada data
     * siswa yang login. Unduhan periode tunggal hanya boleh untuk periode terbuka.
     */
    public function unduh(Request $request, string $jenis, DokumenSiswaPdf $dokumen)
    {
        if (! in_array($jenis, self::JENIS_UNDUH, true)) {
            return response()->json(['pesan' => 'Jenis dokumen tidak dikenal.'], 404);
        }

        $pengguna = $request->user();
        $siswa    = $pengguna->siswa;

        if (! $siswa) {
            return response()->json(['pesan' => 'Data siswa tidak ditemukan.'], 404);
        }

        $periodeSiswa = NilaiApiController::periodeTersedia($siswa);
        $riwayat  = null;
        $semester = null;
        $filterSemua = null;

        if ($jenis === 'all' && $request->boolean('filter_applied')) {
            $filterSemua = $this->filterUnduhanSemua($request, $siswa, $periodeSiswa);
        } elseif ($jenis !== 'bio') {
            [$terpilih, $semester] = NilaiApiController::pilihPeriode($request, $periodeSiswa);

            if (! $terpilih) {
                return response()->json(['pesan' => 'Tahun ajaran atau semester ini belum bisa dibuka.'], 403);
            }

            $riwayat = SiswaRiwayatKelas::with(['kelas', 'tahunAjaran'])->find($terpilih['riwayat_id']);
        }

        $judul = [
            'bio'    => 'Biodata',
            'nilai'  => 'Nilai',
            'hadir'  => 'Kehadiran',
            'ekskul' => 'Ekstrakurikuler',
            'all'    => 'Dokumen Lengkap',
        ][$jenis];

        $pdf = $dokumen->buat($siswa, $jenis, $riwayat, $semester, $filterSemua);

        NotifikasiApiController::buat(
            $pengguna->id,
            "PDF {$judul} berhasil di unduh",
            "Unduh PDF {$judul} telah berhasil"
        );

        return $pdf->download(strtolower(str_replace(' ', '-', $judul)).'-'.$siswa->nisn.'.pdf');
    }

    /**
     * Validasi filter "Semua Halaman" terhadap riwayat siswa yang sedang login.
     *
     * @param  array<int, array<string, mixed>>  $periodeSiswa
     * @return array<string, mixed>
     */
    private function filterUnduhanSemua(Request $request, SiswaBiodata $siswa, array $periodeSiswa): array
    {
        $request->validate([
            'bio' => ['sometimes', 'boolean'],
            'nilai' => ['sometimes', 'boolean'],
            'hadir' => ['sometimes', 'boolean'],
            'ekskul' => ['sometimes', 'boolean'],
            'naik' => ['sometimes', 'boolean'],
            'sem' => ['sometimes', 'in:Semua,1,2,3,4,5,6,Ganjil,Genap'],
            'ta' => ['sometimes', 'string'],
            'kelas_filter' => ['sometimes', 'string'],
            'slots_present' => ['sometimes', 'boolean'],
            'slots' => ['sometimes', 'array'],
            'slots.*' => ['string', 'in:X,XI,XII'],
            'hide_empty' => ['sometimes', 'boolean'],
        ]);

        $hasSectionOptions = $request->hasAny(['bio', 'nilai', 'hadir', 'ekskul', 'naik']);
        $bagian = [
            'bio' => $hasSectionOptions ? $request->boolean('bio') : true,
            'nilai' => $hasSectionOptions ? $request->boolean('nilai') : true,
            'hadir' => $hasSectionOptions ? $request->boolean('hadir') : true,
            'ekskul' => $hasSectionOptions ? $request->boolean('ekskul') : true,
            'naik' => $hasSectionOptions ? $request->boolean('naik') : true,
        ];
        if (! in_array(true, $bagian, true)) {
            abort(422, 'Pilih minimal satu bagian dokumen.');
        }

        $tahunAjaran = (string) $request->input('ta', 'Semua');
        $daftarTahun = NilaiApiController::tahunAjaranUnduhan($siswa, $periodeSiswa);
        abort_unless(
            $tahunAjaran === 'Semua' || in_array($tahunAjaran, $daftarTahun, true),
            422,
            'Tahun ajaran tidak tersedia.'
        );

        $kelas = (string) $request->input('kelas_filter', 'Semua');
        $daftarKelas = array_column($periodeSiswa, 'kelas');
        abort_unless(
            $kelas === 'Semua' || in_array($kelas, $daftarKelas, true),
            422,
            'Kelas tidak tersedia.'
        );

        $slots = $request->exists('slots_present')
            ? $request->input('slots', [])
            : ['X', 'XI', 'XII'];

        return [
            ...$bagian,
            'sem' => (string) $request->input('sem', 'Semua'),
            'ta' => $tahunAjaran,
            'kelas_filter' => $kelas,
            'slots' => $slots,
            'hide_empty' => $request->boolean('hide_empty'),
            'allowed_ta' => array_values(array_unique($daftarTahun)),
        ];
    }

    /**
     * Semua data register biodata yang ditampilkan pada aplikasi.
     */
    public static function ringkasanBiodata(SiswaBiodata $siswa): array
    {
        $fields = [
            'nama_panggilan', 'nisn', 'nomor_induk', 'jenis_kelamin', 'tempat_lahir',
            'tanggal_lahir', 'agama', 'kewarganegaraan', 'nik', 'anak_ke', 'jumlah_saudara',
            'status_yatim', 'bahasa_sehari_hari', 'alamat_jalan', 'alamat_rt_rw', 'alamat_desa',
            'alamat_kecamatan', 'alamat_kabupaten', 'alamat_provinsi', 'alamat_kode_pos',
            'nomor_hp', 'tempat_tinggal', 'jarak_ke_sekolah_km', 'golongan_darah', 'penyakit',
            'kelainan_fisik', 'tinggi_badan_cm', 'berat_badan_kg', 'sekolah_asal',
            'tanggal_ijazah_smp', 'nomor_ijazah_smp', 'lama_belajar_tahun', 'jenis_registrasi',
            'pindahan_dari_sekolah', 'alasan_pindah', 'kelas_diterima', 'rombel_diterima',
            'tanggal_diterima', 'nama_ayah', 'agama_ayah', 'kewarganegaraan_ayah',
            'pendidikan_ayah', 'pekerjaan_ayah', 'penghasilan_ayah', 'nomor_hp_ayah',
            'keadaan_ayah', 'nama_ibu', 'agama_ibu', 'kewarganegaraan_ibu', 'pendidikan_ibu',
            'pekerjaan_ibu', 'penghasilan_ibu', 'nomor_hp_ibu', 'keadaan_ibu', 'ortu_alamat_jalan',
            'ortu_alamat_rt_rw', 'ortu_alamat_desa', 'ortu_alamat_kecamatan',
            'ortu_alamat_kabupaten', 'ortu_alamat_provinsi', 'ortu_alamat_kode_pos',
            'nama_wali', 'agama_wali', 'kewarganegaraan_wali', 'pendidikan_wali',
            'pekerjaan_wali', 'penghasilan_wali', 'nomor_hp_wali', 'wali_alamat_jalan',
            'wali_alamat_rt_rw', 'wali_alamat_desa', 'wali_alamat_kecamatan',
            'wali_alamat_kabupaten', 'wali_alamat_provinsi', 'wali_alamat_kode_pos',
            'tanggal_keluar', 'kelas_keluar', 'alasan_keluar', 'sekolah_tujuan',
            'nomor_peserta_psaj', 'nomor_skl', 'nomor_ijazah_sma', 'tanggal_ijazah_sma',
            'nomor_transkrip', 'tahun_lulus', 'kegiatan_setelah_lulus', 'catatan',
        ];
        $foto = [];
        foreach (array_keys(FotoSiswa::SLOTS) as $slot) {
            $foto[$slot] = FotoSiswa::sebagaiDataUri($siswa->{$slot});
        }

        if (! collect($foto)->filter()->isNotEmpty()) {
            $fotoLama = FotoSiswa::sebagaiDataUri($siswa->foto);
            $foto['foto_masuk_2x3'] = $fotoLama;
            $foto['foto_masuk_3x4'] = $fotoLama;
        }

        return [
            'nama' => $siswa->nama_lengkap,
            'alamat' => self::gabungAlamat($siswa),
            ...$siswa->only($fields),
            ...$foto,
        ];
    }

    public static function gabungAlamat(SiswaBiodata $siswa): ?string
    {
        $bagian = array_filter([
            $siswa->alamat_jalan,
            $siswa->alamat_rt_rw ? 'RT/RW '.$siswa->alamat_rt_rw : null,
            $siswa->alamat_desa,
            $siswa->alamat_kecamatan,
            $siswa->alamat_kabupaten,
            $siswa->alamat_provinsi,
            $siswa->alamat_kode_pos,
        ], fn ($x) => filled($x));

        return $bagian ? implode(', ', $bagian) : null;
    }
}

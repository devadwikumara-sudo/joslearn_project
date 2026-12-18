<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\CatatanAktivitas;
use App\Models\Admin\CatatanCadangan;
use App\Models\Auth\AkunSiswa;
use App\Models\Auth\Pengguna;
use App\Models\Guru\GuruBiodata;
use App\Models\SekolahTahunAjaran;
use App\Models\SiswaBiodata;
use App\Services\BuatSandiSementara;
use App\Services\CadanganDataSekolah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SettingController extends Controller
{
    private const TABS = [
        'profil' => 'Profil Sekolah',
        'tahun-ajaran' => 'Tahun Ajaran',
        'cadangan' => 'Cadangan',
        'sampah' => 'Tempat Sampah',
        'log' => 'Log Aktivitas',
        'akun' => 'Akun',
    ];

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'profil');
        abort_unless(is_string($tab) && array_key_exists($tab, self::TABS), 404);

        $data = [];

        if ($tab === 'profil') {
            $setting = DB::table('sekolah_identitas')->where('id', 1)->first();
            $pengaturan = DB::table('sekolah_pengaturan')->pluck('isi', 'kunci');
            $kktp = $pengaturan->get('kktp', '75');
            $data = compact('setting', 'kktp');
        } elseif ($tab === 'tahun-ajaran') {
            $tahunAjaranList = SekolahTahunAjaran::query()->orderByDesc('id')->get();
            $semesterBerjalan = DB::table('sekolah_pengaturan')
                ->where('kunci', 'semester_berjalan')
                ->value('isi');
            $semesterBerjalan = in_array($semesterBerjalan, ['Ganjil', 'Genap'], true)
                ? $semesterBerjalan
                : 'Ganjil';
            $data = compact('tahunAjaranList', 'semesterBerjalan');
        } elseif ($tab === 'cadangan') {
            $cadanganList = CatatanCadangan::query()->latest('id')->limit(5)->get();
            $data = compact('cadanganList');
        } elseif ($tab === 'sampah') {
            $siswaTerhapus = SiswaBiodata::onlyTrashed()->orderByDesc('deleted_at')->get();
            $guruTerhapus = GuruBiodata::onlyTrashed()->orderByDesc('deleted_at')->get();
            $data = compact('siswaTerhapus', 'guruTerhapus');
        } elseif ($tab === 'log') {
            $lf = $request->query('lf', '');
            $lq = trim($request->query('lq', ''));
            $who2 = CatatanAktivitas::query()
                ->select('peran')
                ->whereNotNull('peran')
                ->distinct()
                ->pluck('peran')
                ->toArray();
            $userList = Pengguna::query()->pluck('username')->toArray();
            $whoList = array_values(array_unique(array_filter(array_merge($who2, $userList))));
            $query = CatatanAktivitas::with('pengguna.guru')
                ->forAdminLog($lf, $lq)
                ->latest('id');
            $totalLogs = CatatanAktivitas::query()->count();
            $logs = $query->paginate(25)->withQueryString();
            $data = compact('lf', 'lq', 'whoList', 'totalLogs', 'logs');
        } elseif ($tab === 'akun') {
            $pengguna = Pengguna::with('guru')->orderBy('peran')->orderBy('username')->get();
            $akunSiswa = AkunSiswa::with('siswa:id,nama_lengkap,nisn')
                ->orderBy('username')
                ->paginate(25)
                ->withQueryString();
            $data = compact('pengguna', 'akunSiswa');
        }

        return view('admin.setting', [
            ...$data,
            'tab' => $tab,
            'tabs' => self::TABS,
        ]);
    }

    public function pulihkan(Request $request): RedirectResponse
    {
        $tipe = $request->input('tipe');
        $id = $request->input('id');

        if ($tipe === 'siswa') {
            return DB::transaction(function () use ($id): RedirectResponse {
                $item = SiswaBiodata::onlyTrashed()->lockForUpdate()->findOrFail($id);

                foreach (['nisn' => 'NISN', 'nomor_induk' => 'nomor induk'] as $kolom => $label) {
                    $nilai = $item->{$kolom};
                    if ($nilai !== null && SiswaBiodata::query()->where($kolom, $nilai)->exists()) {
                        return back()->with(
                            'error',
                            "Siswa {$item->nama_lengkap} tidak dapat dipulihkan karena {$label} {$nilai} sudah dipakai siswa aktif lain."
                        );
                    }
                }

                $item->restore();

                return back()->with('success', "Siswa {$item->nama_lengkap} berhasil dipulihkan.");
            });
        }

        if ($tipe === 'guru') {
            return DB::transaction(function () use ($id): RedirectResponse {
                $item = GuruBiodata::onlyTrashed()->lockForUpdate()->findOrFail($id);

                foreach (['nip' => 'NIP', 'nuptk' => 'NUPTK'] as $kolom => $label) {
                    $nilai = $item->{$kolom};
                    if ($nilai !== null && GuruBiodata::query()->where($kolom, $nilai)->exists()) {
                        return back()->with(
                            'error',
                            "Guru {$item->nama} tidak dapat dipulihkan karena {$label} {$nilai} sudah dipakai guru aktif lain."
                        );
                    }
                }

                $item->restore();

                return back()->with('success', "Guru {$item->nama} berhasil dipulihkan.");
            });
        }

        return back()->with('error', 'Tipe tidak dikenal.');
    }

    public function hapusPermanenSampah(Request $request): RedirectResponse
    {
        $tipe = $request->input('tipe');
        $id = $request->input('id');

        if ($tipe === 'siswa') {
            return DB::transaction(function () use ($id, $request): RedirectResponse {
                $item = SiswaBiodata::onlyTrashed()->lockForUpdate()->findOrFail($id);
                $nama = $item->nama_lengkap;
                $item->forceDelete();
                $this->catatAktivitas(
                    $request,
                    'hapus_permanen_sampah',
                    "Menghapus permanen data siswa {$nama} dari Tempat Sampah.",
                    'siswa',
                    $item->id
                );

                return back()->with('success', "Siswa {$nama} dihapus permanen.");
            });
        }

        if ($tipe === 'guru') {
            return DB::transaction(function () use ($id, $request): RedirectResponse {
                $item = GuruBiodata::onlyTrashed()->lockForUpdate()->findOrFail($id);
                $nama = $item->nama;
                $item->forceDelete();
                $this->catatAktivitas(
                    $request,
                    'hapus_permanen_sampah',
                    "Menghapus permanen data guru {$nama} dari Tempat Sampah.",
                    'guru',
                    $item->id
                );

                return back()->with('success', "Guru {$nama} dihapus permanen.");
            });
        }

        return back()->with('error', 'Tipe tidak dikenal.');
    }

    public function hapusPermanenSampahTerpilih(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'selected' => ['required', 'array:siswa,guru'],
            'selected.siswa' => ['sometimes', 'array', 'min:1'],
            'selected.siswa.*' => ['required', 'integer', 'distinct', 'min:1'],
            'selected.guru' => ['sometimes', 'array', 'min:1'],
            'selected.guru.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        $siswaIds = $validated['selected']['siswa'] ?? [];
        $guruIds = $validated['selected']['guru'] ?? [];
        $jumlahSiswa = count($siswaIds);
        $jumlahGuru = count($guruIds);
        $jumlahTotal = $jumlahSiswa + $jumlahGuru;

        DB::transaction(function () use ($request, $siswaIds, $guruIds, $jumlahTotal, $jumlahSiswa, $jumlahGuru): void {
            if ($siswaIds !== []) {
                $siswaTerhapus = SiswaBiodata::onlyTrashed()
                    ->whereKey($siswaIds)
                    ->lockForUpdate()
                    ->get();

                abort_unless($siswaTerhapus->count() === count($siswaIds), 404);

                foreach ($siswaTerhapus as $siswa) {
                    $siswa->forceDelete();
                }
            }

            if ($guruIds !== []) {
                $guruTerhapus = GuruBiodata::onlyTrashed()
                    ->whereKey($guruIds)
                    ->lockForUpdate()
                    ->get();

                abort_unless($guruTerhapus->count() === count($guruIds), 404);

                foreach ($guruTerhapus as $guru) {
                    $guru->forceDelete();
                }
            }

            $this->catatAktivitas(
                $request,
                'hapus_permanen_sampah_massal',
                "Menghapus permanen {$jumlahTotal} data dari Tempat Sampah ({$jumlahSiswa} siswa, {$jumlahGuru} guru).",
                'tempat_sampah'
            );
        });

        return back()->with('success', "{$jumlahTotal} data dari Tempat Sampah berhasil dihapus permanen.");
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'desa' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kabupaten' => ['nullable', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'nama_kepala_sekolah' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'tahun_ajaran_aktif_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('sekolah_tahun_ajaran', 'id'),
            ],
            'semester_berjalan' => ['sometimes', 'required', Rule::in(['Ganjil', 'Genap'])],
            'kktp' => ['required', 'numeric', 'between:0,100'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $identitas = [
                'nama' => $validated['nama'],
                'npsn' => $validated['npsn'] ?? null,
                'alamat' => $validated['alamat'] ?? null,
                'desa' => $validated['desa'] ?? null,
                'kecamatan' => $validated['kecamatan'] ?? null,
                'kabupaten' => $validated['kabupaten'] ?? null,
                'provinsi' => $validated['provinsi'] ?? null,
                'nama_kepala_sekolah' => $validated['nama_kepala_sekolah'] ?? null,
                'nip_kepala_sekolah' => $validated['nip_kepala_sekolah'] ?? null,
                'updated_at' => now(),
            ];

            if (DB::table('sekolah_identitas')->where('id', 1)->exists()) {
                DB::table('sekolah_identitas')->where('id', 1)->update($identitas);
            } else {
                DB::table('sekolah_identitas')->insert([
                    'id' => 1,
                    ...$identitas,
                    'created_at' => now(),
                ]);
            }

            if (isset($validated['tahun_ajaran_aktif_id'])) {
                $this->jadikanTahunBerjalan((int) $validated['tahun_ajaran_aktif_id']);
            }

            $pengaturan = ['kktp' => (string) $validated['kktp']];
            if (isset($validated['semester_berjalan'])) {
                $pengaturan['semester_berjalan'] = $validated['semester_berjalan'];
            }

            foreach ($pengaturan as $key => $value) {
                DB::table('sekolah_pengaturan')->updateOrInsert(
                    ['kunci' => $key],
                    ['isi' => $value, 'updated_at' => now()]
                );
            }

            $this->catatAktivitas($request, 'update_setting', 'Memperbarui identitas dan pengaturan sekolah.', 'setting');
        });

        return back()->with('success', 'Pengaturan sekolah berhasil diperbarui.');
    }

    public function tambahTahunAjaran(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_ta' => [
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('sekolah_tahun_ajaran', 'nama'),
            ],
        ], [
            'nama_ta.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
            'nama_ta.unique' => 'Tahun ajaran ini sudah ada.',
        ]);

        $aktif = $request->boolean('aktif')
            || ! SekolahTahunAjaran::query()->where('sedang_berjalan', true)->exists();

        DB::transaction(function () use ($aktif, $request, $validated): void {
            if ($aktif) {
                SekolahTahunAjaran::query()->update(['sedang_berjalan' => false]);
            }

            $tahunAjaran = SekolahTahunAjaran::query()->create([
                'nama' => $validated['nama_ta'],
                'sedang_berjalan' => $aktif,
            ]);

            $this->catatAktivitas(
                $request,
                'tambah_tahun_ajaran',
                "Menambahkan tahun ajaran {$tahunAjaran->nama}.",
                'tahun_ajaran',
                $tahunAjaran->id
            );
        });

        return back()->with('success', "Tahun Ajaran {$validated['nama_ta']} berhasil ditambahkan.");
    }

    public function setTahunAjaranAktif(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ta_id' => ['required', 'integer', Rule::exists('sekolah_tahun_ajaran', 'id')],
            'semester_berjalan' => ['required', Rule::in(['Ganjil', 'Genap'])],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $tahunAjaran = $this->jadikanTahunBerjalan((int) $validated['ta_id']);
            DB::table('sekolah_pengaturan')->updateOrInsert(
                ['kunci' => 'semester_berjalan'],
                ['isi' => $validated['semester_berjalan'], 'updated_at' => now()]
            );
            $this->catatAktivitas(
                $request,
                'ubah_tahun_ajaran_berjalan',
                "Menetapkan {$tahunAjaran->nama} sebagai tahun ajaran berjalan dengan semester {$validated['semester_berjalan']}.",
                'tahun_ajaran',
                $tahunAjaran->id
            );
        });

        return back()->with('success', 'Tahun ajaran aktif dan semester berjalan berhasil diperbarui.');
    }

    public function unduhCadangan(Request $request, CadanganDataSekolah $cadangan): Response
    {
        $backup = $cadangan->buatCadangan((int) $request->user()->id);
        $this->catatAktivitas(
            $request,
            'unduh_cadangan',
            "Mengunduh cadangan data {$backup->nama_file}.",
            'cadangan',
            $backup->id
        );

        return response()->download(
            Storage::disk('local')->path($backup->lokasi),
            $backup->nama_file,
            ['Content-Type' => 'application/json']
        );
    }

    public function pulihkanCadangan(Request $request, CadanganDataSekolah $cadangan): RedirectResponse
    {
        $validated = $request->validate([
            'backup_file' => ['required', 'file', 'mimes:json', 'extensions:json', 'max:102400'],
            'konfirmasi' => ['required', 'string', Rule::in(['pemulihan'])],
        ], [
            'konfirmasi.in' => 'Ketik pemulihan untuk menyetujui pemulihan cadangan.',
            'backup_file.mimes' => 'File yang dipilih harus berupa cadangan JSON.',
            'backup_file.extensions' => 'Ekstensi file cadangan harus .json.',
        ]);

        $restorePoint = $cadangan->pulihkan(
            $validated['backup_file']->get(),
            (int) $request->user()->id
        );
        $this->catatAktivitas(
            $request,
            'pulihkan_cadangan',
            "Memulihkan data dari file {$validated['backup_file']->getClientOriginalName()}. Cadangan sebelum pemulihan: {$restorePoint->nama_file}.",
            'cadangan',
            $restorePoint->id
        );

        return back()->with('success', 'Data berhasil dipulihkan. Cadangan sebelum pemulihan juga telah dibuat.');
    }

    public function hapusDataTahunAjaran(Request $request, CadanganDataSekolah $cadangan): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => [
                'required',
                'integer',
                Rule::exists('sekolah_tahun_ajaran', 'id'),
            ],
            'konfirmasi' => ['required', 'string'],
        ]);

        $tahunAjaran = SekolahTahunAjaran::query()->findOrFail($validated['tahun_ajaran_id']);
        $teksKonfirmasi = 'HAPUS '.$tahunAjaran->nama;

        if (! hash_equals($teksKonfirmasi, $validated['konfirmasi'])) {
            throw ValidationException::withMessages([
                'konfirmasi' => "Ketik {$teksKonfirmasi} untuk menghapus data tahun ajaran ini.",
            ]);
        }

        $backup = $cadangan->buatCadangan((int) $request->user()->id);

        DB::transaction(function () use ($request, $tahunAjaran, $backup): void {
            $riwayatIds = DB::table('siswa_riwayat_kelas')
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->pluck('id');

            if ($riwayatIds->isNotEmpty()) {
                DB::table('siswa_nilai')->whereIn('riwayat_kelas_id', $riwayatIds)->delete();
                DB::table('siswa_kehadiran')->whereIn('riwayat_kelas_id', $riwayatIds)->delete();
                DB::table('siswa_ekskul')->whereIn('riwayat_kelas_id', $riwayatIds)->delete();
                DB::table('siswa_riwayat_mutasi')->whereIn('riwayat_kelas_id', $riwayatIds)->delete();
                DB::table('siswa_riwayat_kelas')->whereIn('id', $riwayatIds)->delete();
            }

            DB::table('guru_wali_kelas')->where('tahun_ajaran_id', $tahunAjaran->id)->delete();
            DB::table('guru_mengajar')->where('tahun_ajaran_id', $tahunAjaran->id)->delete();
            DB::table('catatan_kenaikan_kelas')
                ->where('tahun_ajaran_asal_id', $tahunAjaran->id)
                ->orWhere('tahun_ajaran_tujuan_id', $tahunAjaran->id)
                ->delete();

            $this->catatAktivitas(
                $request,
                'hapus_data_tahun_ajaran',
                "Menghapus seluruh data akademik tahun ajaran {$tahunAjaran->nama}; cadangan {$backup->nama_file} dibuat terlebih dahulu.",
                'tahun_ajaran',
                $tahunAjaran->id
            );
        });

        return back()->with(
            'success',
            "Seluruh data akademik {$tahunAjaran->nama} berhasil dihapus. Cadangan {$backup->nama_file} telah dibuat."
        );
    }

    public function hapusAkun(Request $request, int $id): RedirectResponse
    {
        if ($id === (int) $request->user()->id) {
            return back()->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        return DB::transaction(function () use ($request, $id): RedirectResponse {
            $pengguna = Pengguna::query()->lockForUpdate()->findOrFail($id);

            if (
                $pengguna->peran === 'admin'
                && $pengguna->aktif
                && Pengguna::query()->where('peran', 'admin')->where('aktif', true)->lockForUpdate()->count() <= 1
            ) {
                return back()->with('error', 'Admin aktif terakhir tidak dapat dihapus.');
            }

            $username = $pengguna->username;
            $this->catatAktivitas(
                $request,
                'hapus_akun',
                "Menghapus akun {$username}.",
                'akun_pengguna',
                $pengguna->id
            );
            $pengguna->delete();

            return back()->with('success', "Akun {$username} berhasil dihapus.");
        });
    }

    public function resetSandiAdmin(
        Request $request,
        BuatSandiSementara $buatSandiSementara,
        int $id
    ): RedirectResponse {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $pengguna = Pengguna::query()
            ->where('peran', 'admin')
            ->findOrFail($id);

        abort_if($pengguna->id === (int) $request->user()->id, 403);

        $sandiSementara = DB::transaction(function () use ($request, $pengguna, $buatSandiSementara): string {
            $sandiSementara = $buatSandiSementara->buat($pengguna);
            $this->catatAktivitas(
                $request,
                'reset_sandi_admin_oleh_admin',
                "Mereset sandi akun admin {$pengguna->username}.",
                'akun_pengguna',
                $pengguna->id
            );

            return $sandiSementara;
        });

        return redirect()
            ->route('admin.setting', ['tab' => 'akun'])
            ->with('success', "Sandi akun {$pengguna->username} berhasil direset.")
            ->with('sandi_sementara', [
                'username' => $pengguna->username,
                'password' => $sandiSementara,
            ]);
    }

    public function updateProfilAkun(Request $request, int $id): RedirectResponse
    {
        $pengguna = Pengguna::query()
            ->whereIn('peran', ['admin', 'guru'])
            ->findOrFail($id);

        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }
        $username = $request->input('username');
        if (is_string($username)) {
            $request->merge(['username' => trim($username)]);
        }

        if ($request->has('aktif') && $pengguna->peran !== 'guru') {
            throw ValidationException::withMessages([
                'aktif' => 'Status akun hanya dapat diubah untuk akun guru.',
            ]);
        }

        $emailBaru = $request->input('email');
        $usernameBaru = $request->input('username', $pengguna->username);
        $mengubahIdentitasAdminLain = $pengguna->peran === 'admin'
            && $pengguna->id !== (int) $request->user()->id
            && ($emailBaru !== $pengguna->email || $usernameBaru !== $pengguna->username);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:120',
            ],
            'username' => $pengguna->peran === 'admin'
                ? ['sometimes', 'required', 'string', 'max:50', Rule::unique('akun_pengguna', 'username')->ignore($pengguna->id)]
                : ['prohibited'],
            'aktif' => ['sometimes', 'boolean'],
            'current_password' => $mengubahIdentitasAdminLain
                ? ['required', 'current_password']
                : ['nullable', 'current_password'],
        ], [
            'nama.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
            'current_password.required' => 'Konfirmasi kata sandi admin yang sedang login wajib diisi.',
        ]);

        $emailSudahDigunakan = Pengguna::query()
            ->whereRaw('LOWER(email) = ?', [$validated['email']])
            ->where('id', '<>', $pengguna->id)
            ->exists();
        if ($emailSudahDigunakan) {
            throw ValidationException::withMessages([
                'email' => 'Email ini sudah digunakan oleh akun lain.',
            ]);
        }

        $nama = trim($validated['nama']);
        $usernameLama = $pengguna->username;
        $usernameBaru = $validated['username'] ?? $pengguna->username;
        $emailLama = $pengguna->email;
        $statusAkunBaru = $pengguna->peran === 'guru' && array_key_exists('aktif', $validated)
            ? (bool) $validated['aktif']
            : $pengguna->aktif;
        $statusAkunBerubah = $pengguna->peran === 'guru' && $statusAkunBaru !== $pengguna->aktif;

        DB::transaction(function () use (
            $request,
            $pengguna,
            $nama,
            $validated,
            $statusAkunBaru,
            $statusAkunBerubah,
            $usernameLama,
            $usernameBaru,
            $emailLama
        ): void {
            $pengguna->nama = $nama;
            $pengguna->username = $usernameBaru;
            $pengguna->email = $validated['email'];
            if ($pengguna->peran === 'guru') {
                $pengguna->aktif = $statusAkunBaru;
            }
            $pengguna->save();

            if ($pengguna->peran === 'guru' && $pengguna->guru) {
                $pengguna->guru->update([
                    'nama' => $nama,
                    'email' => $validated['email'],
                ]);
            }

            $keterangan = "Memperbarui profil akun {$usernameLama}. "
                .'Username: '.$usernameLama.' → '.$usernameBaru.'. '
                .'Email: '.$this->maskEmail($emailLama).' → '.$this->maskEmail($validated['email']).'.';
            if ($statusAkunBerubah) {
                $keterangan .= ' Status akun guru menjadi '.($statusAkunBaru ? 'aktif' : 'nonaktif').'.';
            }

            $this->catatAktivitas(
                $request,
                'ubah_profil_akun',
                $keterangan,
                'akun_pengguna',
                $pengguna->id
            );
        });

        return back()->with(
            'success',
            $request->has('aktif')
                ? 'Nama, email, dan status akun guru berhasil diperbarui.'
                : ($request->has('username')
                    ? 'Profil akun administrator berhasil diperbarui.'
                    : 'Nama dan email akun berhasil diperbarui.')
        );
    }

    public function hapusLog(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lf' => ['nullable', 'string', 'max:50'],
            'lq' => ['nullable', 'string', 'max:255'],
            'current_password' => ['required', 'current_password'],
        ]);

        $lf = $validated['lf'] ?? '';
        $lq = trim($validated['lq'] ?? '');

        return DB::transaction(function () use ($request, $lf, $lq): RedirectResponse {
            $query = CatatanAktivitas::query()
                ->forAdminLog($lf, $lq)
                ->where('created_at', '<', now()->subDays(30));
            $jumlah = $query->count();

            if ($jumlah > 0) {
                $query->delete();
                $this->catatAktivitas(
                    $request,
                    'hapus_log_aktivitas',
                    "Menghapus {$jumlah} catatan aktivitas sesuai filter.",
                    'catatan_aktivitas'
                );
            }

            $pesan = $jumlah > 0
                ? "{$jumlah} catatan aktivitas sesuai filter dan berusia lebih dari 30 hari berhasil dihapus."
                : 'Tidak ada catatan aktivitas lebih dari 30 hari yang cocok untuk dihapus.';

            return redirect()
                ->route('admin.setting', ['tab' => 'log', 'lf' => $lf, 'lq' => $lq])
                ->with('success', $pesan);
        });
    }

    private function jadikanTahunBerjalan(int $id): SekolahTahunAjaran
    {
        $tahunAjaran = SekolahTahunAjaran::query()->lockForUpdate()->findOrFail($id);
        SekolahTahunAjaran::query()->update(['sedang_berjalan' => false]);
        $tahunAjaran->update(['sedang_berjalan' => true]);

        return $tahunAjaran;
    }

    private function catatAktivitas(
        Request $request,
        string $aksi,
        string $keterangan,
        string $objekTipe,
        ?int $objekId = null
    ): void {
        CatatanAktivitas::query()->create([
            'pengguna_id' => $request->user()->id,
            'peran' => $request->user()->peran,
            'aksi' => $aksi,
            'keterangan' => $keterangan,
            'objek_tipe' => $objekTipe,
            'objek_id' => $objekId,
            'alamat_ip' => $request->ip(),
        ]);
    }

    private function maskEmail(?string $email): string
    {
        if (! $email || ! str_contains($email, '@')) {
            return '****';
        }

        [$localPart, $domain] = explode('@', $email, 2);
        $visiblePrefix = substr($localPart, 0, min(2, strlen($localPart)));

        return $visiblePrefix.'****@'.$domain;
    }
}

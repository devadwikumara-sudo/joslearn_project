<?php

use App\Http\Controllers\Admin\AcademicRecordController;
use App\Http\Controllers\Admin\AlumniController;
use App\Http\Controllers\Admin\DashboardAdminController;
use App\Http\Controllers\Admin\DataGuruController;
use App\Http\Controllers\Admin\DataSiswaController;
use App\Http\Controllers\Admin\FormPendataanController;
use App\Http\Controllers\Admin\GuruMasterController;
use App\Http\Controllers\Admin\ImportBatchController;
use App\Http\Controllers\Admin\ImportDataController;
use App\Http\Controllers\Admin\ImportTemplateController;
use App\Http\Controllers\Admin\KenaikanKelasController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\LogAktivitasController;
use App\Http\Controllers\Admin\MasterKelasController;
use App\Http\Controllers\Admin\MutasiSiswaController;
use App\Http\Controllers\Admin\PdfCetakController;
use App\Http\Controllers\Admin\PelacakanAlumniController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GantiPasswordController;
use App\Http\Controllers\Auth\ResetSandiSiswaController;
use App\Http\Controllers\Guru\BerandaGuruController;
use App\Http\Controllers\Guru\DataSiswaGuruController;
use App\Http\Controllers\Guru\InputNilaiMapelController;
use App\Http\Controllers\Guru\LogAktivitasGuruController;
use App\Http\Controllers\Guru\SettingGuruController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// ─── ALUR LOGIN & AUTENTIKASI GURU & ADMIN ───────────────────────────────────

// 1. Halaman Login (Login.png)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// 2. Halaman Pendaftaran Akun (DAFTAR (1).png)
Route::get('/daftar', [AuthController::class, 'showDaftar'])->name('daftar')->middleware('guest');
Route::post('/daftar', [AuthController::class, 'daftar'])->name('daftar.post')->middleware(['guest', 'throttle:web-auth']);

// 3. Informasi Reset Sandi (Reset sandi.png)
Route::get('/reset-sandi', [AuthController::class, 'showResetSandi'])->name('reset-sandi')->middleware('guest');
Route::get('/reset-sandi-admin', [AuthController::class, 'showResetSandiAdmin'])
    ->name('reset-sandi-admin')->middleware('guest');
Route::post('/reset-sandi-admin', [AuthController::class, 'resetSandiAdmin'])
    ->name('reset-sandi-admin.post')->middleware('guest');

// Rute lama tetap tersedia sebagai redirect ke alur perubahan kata sandi berbasis sesi.
Route::get('/buat-kata-sandi-baru', fn () => redirect()->route('ganti-password'))
    ->name('buat-kata-sandi-baru')->middleware('auth');
Route::post('/buat-kata-sandi-baru', fn () => redirect()->route('ganti-password'))
    ->name('buat-kata-sandi-baru.post')->middleware('auth');

Route::get('/selesai-kata-sandi', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->peran === 'admin'
        ? redirect()->route('admin.dashboard')
        : redirect()->route('guru.beranda');
})->name('selesai-kata-sandi');

// Reset kata sandi siswa dari tautan email (diminta lewat aplikasi mobile; tanpa OTP).
Route::get('/siswa/reset-sandi', [ResetSandiSiswaController::class, 'show'])->name('siswa.reset-sandi')->middleware('throttle:30,1');
Route::post('/siswa/reset-sandi', [ResetSandiSiswaController::class, 'simpan'])->name('siswa.reset-sandi.simpan')->middleware('throttle:30,1');

// Ganti password (wajib ganti pertama login)
Route::middleware(['auth'])->group(function () {
    Route::get('/ganti-password', [GantiPasswordController::class, 'show'])->name('ganti-password');
    Route::post('/ganti-password', [GantiPasswordController::class, 'update'])->name('ganti-password.update');
});

// ─── ROOT REDIRECT ────────────────────────────────────────────────────────────
Route::get('/', function () {
    if (auth()->check()) {
        $peran = auth()->user()->peran;

        return $peran === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('guru.beranda');
    }

    return redirect()->route('login');
});

// ─── AREA ADMIN (hanya admin) ─────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin.only'])->group(function () {

    // Dashboard Admin (dashboard admin.png)
    Route::get('/dashboard', [DashboardAdminController::class, 'index'])->name('dashboard');

    // Form Pendataan (form pendataan.png)
    Route::get('/form-pendataan', [FormPendataanController::class, 'index'])->name('form-pendataan');
    Route::post('/form-pendataan', [FormPendataanController::class, 'store'])->name('form-pendataan.store');
    Route::get('/form-pendataan/{id}/edit', [FormPendataanController::class, 'edit'])->name('form-pendataan.edit');
    Route::put('/form-pendataan/{id}', [FormPendataanController::class, 'update'])->name('form-pendataan.update');

    // Data Siswa (data siswa.png)
    Route::get('/data-siswa', [DataSiswaController::class, 'index'])->name('data-siswa');
    Route::get('/data-siswa/export', [DataSiswaController::class, 'export'])->name('data-siswa.export');
    Route::get('/data-siswa/pdf-semua', [DataSiswaController::class, 'pdfAll'])->name('data-siswa.pdf-all');
    Route::post('/data-siswa/bulk-update', [DataSiswaController::class, 'bulkUpdate'])->name('data-siswa.bulk-update');
    Route::delete('/data-siswa/bulk-delete', [DataSiswaController::class, 'bulkDestroy'])->name('data-siswa.bulk-delete');
    Route::get('/data-siswa/create', [FormPendataanController::class, 'index'])->name('data-siswa.create');
    Route::get('/data-siswa/{id}/berkas/{jenis}', [DataSiswaController::class, 'berkas'])->name('data-siswa.berkas');
    Route::get('/data-siswa/{id}/foto', [DataSiswaController::class, 'foto'])->name('data-siswa.foto');
    Route::get('/data-siswa/{id}', [DataSiswaController::class, 'show'])->name('data-siswa.show');
    Route::get('/data-siswa/{id}/edit', [FormPendataanController::class, 'edit'])->name('data-siswa.edit');
    Route::get('/data-siswa/{id}/pdf', [PdfCetakController::class, 'single'])->name('data-siswa.pdf');
    Route::match(['get', 'post'], '/data-siswa/pdf-batch', [PdfCetakController::class, 'batch'])->name('data-siswa.pdf-batch');
    Route::get('/pdf/siswa/{id}', [PdfCetakController::class, 'single'])->name('pdf.siswa');
    Route::match(['get', 'post'], '/pdf/batch', [PdfCetakController::class, 'batch'])->name('pdf.batch');
    Route::post('/data-siswa', [FormPendataanController::class, 'store'])->name('data-siswa.store');
    Route::put('/data-siswa/{id}', [FormPendataanController::class, 'update'])->name('data-siswa.update');
    Route::delete('/data-siswa/{id}', [DataSiswaController::class, 'destroy'])->name('data-siswa.destroy');

    // Data Guru (data guru.png)
    Route::get('/guru-master', [GuruMasterController::class, 'index'])->name('guru-master');
    Route::get('/data-guru', fn () => redirect()->route('admin.guru-master', ['tab' => 'guru']))->name('data-guru');
    Route::post('/data-guru', [DataGuruController::class, 'store'])->name('data-guru.store');
    Route::post('/data-guru/{id}/buat-akun', [DataGuruController::class, 'buatAkun'])->name('data-guru.buat-akun');
    Route::post('/data-guru/{id}/reset-sandi', [DataGuruController::class, 'resetSandi'])->name('data-guru.reset-sandi');
    Route::get('/data-guru/{id}/edit', [DataGuruController::class, 'edit'])->name('data-guru.edit');
    Route::put('/data-guru/{id}', [DataGuruController::class, 'update'])->name('data-guru.update');
    Route::delete('/data-guru/{id}', [DataGuruController::class, 'destroy'])->name('data-guru.destroy');

    // Import Fleksibel API (Universal Batch Save)
    Route::post('/import/preview-match', [ImportBatchController::class, 'previewMatch'])->name('import.preview-match');
    Route::post('/import/metadata', [ImportBatchController::class, 'metadata'])->name('import.metadata');
    Route::post('/import/start-batch', [ImportBatchController::class, 'startBatch'])->name('import.start-batch');
    Route::post('/import/save-batch', [ImportBatchController::class, 'saveBatch'])->name('import.save-batch');
    Route::post('/import/fail-batch', [ImportBatchController::class, 'failBatch'])->name('import.fail-batch');
    Route::get('/import/batches/{batch}', [ImportBatchController::class, 'showManagedBatch'])
        ->whereNumber('batch')->name('import.batch.show');
    Route::put('/import/batches/{batch}/records/{record}', [ImportBatchController::class, 'updateManagedRecord'])
        ->whereNumber(['batch', 'record'])->name('import.batch.records.update');
    Route::delete('/import/batches/{batch}', [ImportBatchController::class, 'destroyManagedBatch'])
        ->whereNumber('batch')->name('import.batch.destroy');
    Route::delete('/import/{jenis}/hapus-semua', [ImportBatchController::class, 'destroyAllForYear'])
        ->whereIn('jenis', ['nilai', 'kehadiran', 'ekskul'])->name('import.batch.destroy-all');

    // Import Data (halaman gabungan)
    Route::get('/import', [ImportDataController::class, 'index'])->name('import');
    Route::get('/import/template/{jenis}', [ImportDataController::class, 'downloadTemplate'])
        ->whereIn('jenis', ['siswa', 'guru', 'nilai', 'kehadiran', 'ekskul', 'kokurikuler'])->name('import.template');
    Route::get('/import-data', function (Request $request) {
        $query = $request->query();
        if (isset($query['jenis']) && ! isset($query['tab'])) {
            $query['tab'] = $query['jenis'];
            unset($query['jenis']);
        }

        return redirect()->route('admin.import', $query);
    })->name('import-data');
    Route::get('/import-data/template/{jenis}', [ImportDataController::class, 'downloadTemplate'])
        ->whereIn('jenis', ['siswa', 'guru', 'nilai', 'kehadiran', 'ekskul', 'kokurikuler'])->name('import-data.template');

    // Import Siswa
    Route::get('/import/siswa', fn () => redirect()->route('admin.import', ['tab' => 'siswa']))
        ->name('import.siswa');
    Route::get('/import/siswa/template', [ImportTemplateController::class, 'download'])->defaults('jenis', 'siswa')->name('import.siswa.template');
    Route::get('/import/guru/template', [ImportTemplateController::class, 'download'])->defaults('jenis', 'guru')->name('import.guru.template');

    // Import Nilai (import nilai.png)
    Route::get('/import/nilai', fn () => redirect()->route('admin.import', ['tab' => 'nilai']))
        ->name('import.nilai');
    Route::post('/import/nilai', fn () => redirect()->route('admin.import', ['tab' => 'nilai']))->name('import.nilai.store');
    Route::post('/import/nilai/upload', fn () => redirect()->route('admin.import', ['tab' => 'nilai']))->name('import.nilai.upload');
    Route::get('/import/nilai/template', [ImportTemplateController::class, 'download'])->defaults('jenis', 'nilai')->name('import.nilai.template');
    Route::post('/import/nilai/confirm', fn () => redirect()->route('admin.import', ['tab' => 'nilai']))->name('import.nilai.confirm');

    // Import Ekskul (import ekskul.png)
    Route::get('/import/ekskul', fn () => redirect()->route('admin.import', ['tab' => 'ekskul']))
        ->name('import.ekskul');
    Route::post('/import/ekskul', fn () => redirect()->route('admin.import', ['tab' => 'ekskul']))->name('import.ekskul.store');
    Route::post('/import/ekskul/upload', fn () => redirect()->route('admin.import', ['tab' => 'ekskul']))->name('import.ekskul.upload');
    Route::get('/import/ekskul/template', [ImportTemplateController::class, 'download'])->defaults('jenis', 'ekskul')->name('import.ekskul.template');

    // Import Kehadiran (import kehadiran.png)
    Route::get('/import/kehadiran', fn () => redirect()->route('admin.import', ['tab' => 'kehadiran']))
        ->name('import.kehadiran');
    Route::post('/import/kehadiran', fn () => redirect()->route('admin.import', ['tab' => 'kehadiran']))->name('import.kehadiran.store');
    Route::post('/import/kehadiran/upload', fn () => redirect()->route('admin.import', ['tab' => 'kehadiran']))->name('import.kehadiran.upload');
    Route::get('/import/kehadiran/template', [ImportTemplateController::class, 'download'])->defaults('jenis', 'kehadiran')->name('import.kehadiran.template');

    // Import Kokurikuler
    Route::get('/import/kokurikuler', fn () => redirect()->route('admin.import', ['tab' => 'kokurikuler']))
        ->name('import.kokurikuler');
    Route::post('/import/kokurikuler', fn () => redirect()->route('admin.import', ['tab' => 'kokurikuler']))->name('import.kokurikuler.store');
    Route::post('/import/kokurikuler/upload', fn () => redirect()->route('admin.import', ['tab' => 'kokurikuler']))->name('import.kokurikuler.upload');
    Route::get('/import/kokurikuler/template', [ImportTemplateController::class, 'download'])->defaults('jenis', 'kokurikuler')->name('import.kokurikuler.template');

    // Kenaikan & Mutasi
    Route::get('/kenaikan-mutasi', [KenaikanKelasController::class, 'index'])->name('kenaikan-mutasi');
    Route::get('/kenaikan-kelas', function (Request $request) {
        return redirect()->route('admin.kenaikan-mutasi', array_merge($request->query(), ['tab' => 'kenaikan']));
    })->name('kenaikan-kelas');
    Route::post('/kenaikan-kelas/proses', [KenaikanKelasController::class, 'proses'])->name('kenaikan-kelas.proses');

    Route::get('/mutasi-siswa', function (Request $request) {
        return redirect()->route('admin.kenaikan-mutasi', array_merge($request->query(), ['tab' => 'mutasi']));
    })->name('mutasi-siswa');
    Route::post('/mutasi-siswa', [MutasiSiswaController::class, 'store'])->name('mutasi-siswa.store');

    // Alumni & Kontrol (alumni dan kontrol.png)
    Route::get('/alumni', [AlumniController::class, 'index'])->name('alumni');
    Route::get('/alumni/export', [AlumniController::class, 'export'])->name('alumni.export');
    Route::delete('/alumni/bulk-delete', [AlumniController::class, 'bulkDestroy'])->name('alumni.bulk-delete');
    Route::get('/alumni/{id}/biodata', [AlumniController::class, 'editBiodata'])->name('alumni.biodata.edit');
    Route::get('/alumni/{id}/edit-data', [AlumniController::class, 'editData'])->name('alumni.edit-data');
    Route::get('/alumni/{id}', [AlumniController::class, 'show'])->name('alumni.show');
    Route::put('/alumni/{id}', [AlumniController::class, 'update'])->name('alumni.update');
    Route::post('/alumni/{id}/batalkan-kelulusan', [AlumniController::class, 'cancelGraduation'])->name('alumni.cancel-graduation');
    Route::post('/alumni/{id}/batalkan-pindah-keluar', [AlumniController::class, 'cancelTransfer'])->name('alumni.cancel-transfer');

    // URL halaman lama mengarah ke panel Pelacakan pada halaman Alumni gabungan.
    Route::get('/pelacakan-alumni', function (Request $request) {
        return redirect()->route('admin.alumni', array_filter([
            'tab' => 'pelacakan',
            'aj' => 'Alumni (Lulus)',
            'ay' => $request->query('lcy'),
            'aq' => $request->query('aq'),
            'page' => $request->query('page'),
        ], static fn ($value): bool => $value !== null && $value !== ''));
    })->name('pelacakan-alumni');
    Route::post('/pelacakan-alumni', [PelacakanAlumniController::class, 'store'])->name('pelacakan-alumni.store');
    Route::delete('/pelacakan-alumni/{id}', [PelacakanAlumniController::class, 'destroy'])->name('pelacakan-alumni.destroy');

    // Laporan dan kualitas data (laporan.png)
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    Route::match(['get', 'post'], '/laporan/cetak', [LaporanController::class, 'cetak'])->name('laporan.cetak');
    Route::get('/laporan/pdf', [LaporanController::class, 'cetak'])->name('laporan.pdf');

    // URL halaman lama tetap mengarah ke tab Kualitas Data.
    Route::get('/cek-kualitas-data', function (Request $request) {
        return redirect()->route('admin.laporan', [
            'tab' => 'kualitas',
            ...$request->only(['jenis', 'export']),
        ]);
    })->name('cek-kualitas-data');
    Route::get('/cek-kualitas-data/export', function (Request $request) {
        return redirect()->route('admin.laporan', [
            'tab' => 'kualitas',
            ...$request->only(['jenis']),
            'export' => 1,
        ]);
    })->name('cek-kualitas-data.export');

    // URL halaman lama tetap mengarah ke tab gabungan.
    Route::get('/log-aktivitas', function (Request $request) {
        return redirect()->route('admin.setting', [
            'tab' => 'log',
            ...$request->only(['lf', 'lq', 'page']),
        ]);
    })->name('log-aktivitas');
    Route::get('/log-aktivitas/export', [LogAktivitasController::class, 'export'])->name('log-aktivitas.export');

    // Master Kelas & Mapel (master class.png)
    Route::get('/master-kelas', fn () => redirect()->route('admin.guru-master', ['tab' => 'kelas']))->name('master-kelas');
    Route::post('/master-kelas', [MasterKelasController::class, 'store'])->name('master-kelas.store');
    Route::delete('/master-kelas/{id}', [MasterKelasController::class, 'destroy'])->name('master-kelas.destroy');
    Route::delete('/master-mapel/{id}', [MasterKelasController::class, 'destroy'])->name('master-mapel.destroy');

    // Kenaikan Kelas — batalkan
    Route::post('/kenaikan-kelas/{id}/batalkan', [KenaikanKelasController::class, 'batalkan'])->name('kenaikan-kelas.batalkan');
    Route::delete('/kenaikan-kelas/{id}/siswa/{siswaId}', [KenaikanKelasController::class, 'batalkanSiswa'])->name('kenaikan-kelas.siswa.batalkan');

    // Import Guru (admin)
    Route::get('/import/guru', fn () => redirect()->route('admin.import', ['tab' => 'guru']))
        ->name('import.guru');

    // Tempat Sampah
    Route::get('/sampah', fn () => redirect()->route('admin.setting', ['tab' => 'sampah']))->name('sampah');
    Route::post('/sampah/pulihkan', [SettingController::class, 'pulihkan'])->name('sampah.pulihkan');
    Route::delete('/sampah/hapus-permanen', [SettingController::class, 'hapusPermanenSampah'])->name('sampah.hapus-permanen');
    Route::delete('/sampah/hapus-permanen/terpilih', [SettingController::class, 'hapusPermanenSampahTerpilih'])
        ->name('sampah.hapus-permanen-terpilih');

    // Setting (setting.png)
    Route::get('/setting', [SettingController::class, 'index'])->name('setting');
    Route::put('/setting', [SettingController::class, 'update'])->name('setting.update');
    Route::post('/setting/tahun-ajaran', [SettingController::class, 'tambahTahunAjaran'])->name('setting.tahun-ajaran.tambah');
    Route::post('/setting/tahun-ajaran/aktif', [SettingController::class, 'setTahunAjaranAktif'])->name('setting.tahun-ajaran.aktif');
    Route::post('/setting/cadangan/unduh', [SettingController::class, 'unduhCadangan'])->name('setting.cadangan.unduh');
    Route::post('/setting/cadangan/pulihkan', [SettingController::class, 'pulihkanCadangan'])->name('setting.cadangan.pulihkan');
    Route::delete('/setting/tahun-ajaran/hapus-data', [SettingController::class, 'hapusDataTahunAjaran'])->name('setting.tahun-ajaran.hapus-data');
    Route::delete('/setting/akun/{id}', [SettingController::class, 'hapusAkun'])->name('setting.akun.hapus');
    Route::post('/setting/akun/{id}/reset-sandi', [SettingController::class, 'resetSandiAdmin'])
        ->middleware('throttle:5,1')->name('setting.akun.reset-sandi');
    Route::put('/setting/akun/{id}/profil', [SettingController::class, 'updateProfilAkun'])->name('setting.akun.profil');
    Route::delete('/setting/log', [SettingController::class, 'hapusLog'])->name('setting.log.hapus');
});

// ─── AREA GURU (hanya guru) ───────────────────────────────────────────────────
Route::prefix('guru')->name('guru.')->middleware(['auth', 'role.web'])->group(function () {

    // Beranda Guru (beranda guru.png)
    Route::get('/beranda', [BerandaGuruController::class, 'index'])->name('beranda');
    Route::get('/dashboard', fn () => redirect()->route('guru.beranda'))->name('dashboard');
    Route::get('/log-aktivitas', [LogAktivitasGuruController::class, 'index'])->name('log-aktivitas');
    Route::get('/setting', [SettingGuruController::class, 'index'])->name('setting');
    Route::put('/setting/profil', [SettingGuruController::class, 'updateProfil'])->name('setting.profil');
    Route::put('/setting/password', [SettingGuruController::class, 'updateKataSandi'])->name('setting.password');

    // Data siswa hanya tersedia setelah admin memberi penugasan.
    Route::middleware('guru.assigned')->group(function (): void {
        Route::get('/data-siswa', [DataSiswaGuruController::class, 'index'])->name('data-siswa');
        Route::get('/data-siswa/export', [DataSiswaGuruController::class, 'export'])->name('data-siswa.export');
        Route::get('/data-siswa/pdf-semua', [DataSiswaGuruController::class, 'pdfAll'])->name('data-siswa.pdf-all');
        Route::post('/data-siswa/pdf-terpilih', [DataSiswaGuruController::class, 'pdfSelected'])->name('data-siswa.pdf-selected');
        Route::get('/data-siswa/pdf-batch', [PdfCetakController::class, 'batch'])->name('data-siswa.pdf-batch');
        Route::get('/data-siswa/wali', [DataSiswaGuruController::class, 'wali'])->name('data-siswa.wali');
        Route::get('/data-siswa/{id}/pdf', [PdfCetakController::class, 'single'])->name('data-siswa.pdf');
        Route::get('/data-siswa/{id}/foto', [DataSiswaController::class, 'foto'])->name('data-siswa.foto');
        Route::get('/data-siswa/{id}/berkas/{jenis}', [DataSiswaController::class, 'berkas'])->name('data-siswa.berkas');
        Route::get('/data-siswa/{id}', [DataSiswaGuruController::class, 'show'])->name('data-siswa.show');
    });

    // Import Fleksibel API (Universal Batch Save - Guru)
    Route::post('/import/preview-match', [ImportBatchController::class, 'previewMatch'])->name('import.preview-match');
    Route::post('/import/metadata', [ImportBatchController::class, 'metadata'])->name('import.metadata');
    Route::post('/import/start-batch', [ImportBatchController::class, 'startBatch'])->name('import.start-batch');
    Route::post('/import/save-batch', [ImportBatchController::class, 'saveBatch'])->name('import.save-batch');
    Route::post('/import/fail-batch', [ImportBatchController::class, 'failBatch'])->name('import.fail-batch');

    // Import Data (halaman gabungan)
    Route::get('/import-data', [ImportDataController::class, 'index'])->name('import-data');
    Route::get('/import-data/template/{jenis}', [ImportDataController::class, 'downloadTemplate'])
        ->whereIn('jenis', ['siswa', 'guru', 'nilai', 'kehadiran', 'ekskul', 'kokurikuler'])->name('import-data.template');

    // URL impor lama diarahkan ke tab halaman gabungan; penyimpanan memakai endpoint batch.
    Route::get('/import-nilai', fn () => redirect()->route('guru.import-data', ['tab' => 'nilai']))->name('import-nilai');
    Route::post('/import-nilai', fn () => redirect()->route('guru.import-data', ['tab' => 'nilai']))->name('import-nilai.store');
    Route::get('/import-ekskul', fn () => redirect()->route('guru.import-data', ['tab' => 'ekskul']))->name('import-ekskul');
    Route::post('/import-ekskul', fn () => redirect()->route('guru.import-data', ['tab' => 'ekskul']))->name('import-ekskul.store');
    Route::get('/import-ketidakhadiran', fn () => redirect()->route('guru.import-data', ['tab' => 'kehadiran']))->name('import-ketidakhadiran');
    Route::post('/import-ketidakhadiran', fn () => redirect()->route('guru.import-data', ['tab' => 'kehadiran']))->name('import-ketidakhadiran.store');
    Route::get('/import-kokurikuler', fn () => redirect()->route('guru.import-data', ['tab' => 'kokurikuler']))->name('import-kokurikuler');
    Route::post('/import-kokurikuler', fn () => redirect()->route('guru.import-data', ['tab' => 'kokurikuler']))->name('import-kokurikuler.store');

    // Input Nilai Mapel (input nilai mapel.png - guru)
    Route::get('/input-nilai-mapel', [InputNilaiMapelController::class, 'index'])->name('input-nilai-mapel');
    Route::post('/input-nilai-mapel', [InputNilaiMapelController::class, 'store'])->name('input-nilai-mapel.store');

    // Kenaikan kelas wali
    Route::get('/kenaikan-mutasi', [KenaikanKelasController::class, 'index'])->name('kenaikan-mutasi');
    Route::get('/kenaikan-kelas', function (Request $request) {
        return redirect()->route('guru.kenaikan-mutasi', array_merge($request->query(), ['tab' => 'kenaikan']));
    })->name('kenaikan-kelas');
    Route::post('/kenaikan-kelas/proses', [KenaikanKelasController::class, 'proses'])->name('kenaikan-kelas.proses');
    Route::post('/kenaikan-kelas/{id}/batalkan', [KenaikanKelasController::class, 'batalkan'])->name('kenaikan-kelas.batalkan');
    Route::delete('/kenaikan-kelas/{id}/siswa/{siswaId}', [KenaikanKelasController::class, 'batalkanSiswa'])->name('kenaikan-kelas.siswa.batalkan');
});

Route::middleware(['auth', 'role.web'])
    ->prefix('data-siswa/{siswa}/rekam-akademik')
    ->name('siswa.akademik.')
    ->where(['jenis' => 'nilai|kehadiran|ekskul'])
    ->group(function (): void {
        Route::post('/{jenis}', [AcademicRecordController::class, 'store'])->name('store');
        Route::put('/{jenis}/{record}', [AcademicRecordController::class, 'update'])->name('update');
        Route::delete('/{jenis}/{record}', [AcademicRecordController::class, 'destroy'])->name('destroy');
        Route::put('/pilihan-mapel', [AcademicRecordController::class, 'simpanPilihanMapel'])->name('pilihan');
    });

// ─── DASHBOARD LAMA (backward compat redirect) ───────────────────────────────
Route::middleware(['auth', 'role.web'])->group(function () {
    Route::get('/dashboard', function () {
        $peran = auth()->user()->peran;

        return $peran === 'admin'
            ? redirect()->route('admin.dashboard')
            : redirect()->route('guru.beranda');
    })->name('dashboard');
});

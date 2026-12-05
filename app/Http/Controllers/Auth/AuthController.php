<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin\CatatanAktivitas;
use App\Models\Auth\Pengguna;
use App\Models\Guru\GuruBiodata;
use App\Services\BuatSandiSementara;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan form login (Login.png).
     */
    public function showLogin()
    {
        if (Auth::check()) {
            if (Auth::user()->wajib_ganti_password) {
                return redirect()->route('ganti-password');
            }

            return Auth::user()->peran === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('guru.beranda');
        }

        return view('login-guru-dan-admin.login');
    }

    /**
     * Proses autentikasi login pengguna (Admin atau Guru) terhubung ke database.
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username, NIP, atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $input = trim($request->username);
        $password = $request->password;
        $remember = $request->boolean('remember');
        $ipRateLimitKey = 'login-web-ip:'.$request->ip();
        if (RateLimiter::tooManyAttempts($ipRateLimitKey, 20)) {
            return $this->redirectLoginTerkunci($request, $ipRateLimitKey);
        }
        RateLimiter::hit($ipRateLimitKey, 60);

        $rateLimitKey = 'login-web:'.Str::lower($input).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            return $this->redirectLoginTerkunci($request, $rateLimitKey);
        }

        $pengguna = Pengguna::query()->where('username', $input)->first();
        if (! $pengguna) {
            $pengguna = Pengguna::query()
                ->whereRaw('LOWER(email) = ?', [Str::lower($input)])
                ->first();
        }

        $credentials = [
            'username' => $pengguna?->username ?? $input,
            'password' => $password,
        ];
        if (! $pengguna || ! Auth::validate($credentials)) {
            RateLimiter::hit($rateLimitKey, 60);

            return back()->withInput($request->only('username'))->withErrors([
                'username' => 'Username, NIP, email, atau kata sandi salah.',
            ]);
        }

        RateLimiter::clear($rateLimitKey);

        if (! $pengguna->aktif) {
            return back()->withInput($request->only('username'))->withErrors([
                'username' => 'Akun Anda dinonaktifkan. Silakan hubungi administrator sekolah.',
            ]);
        }

        if (! in_array($pengguna->peran, ['admin', 'guru'], true)) {
            return back()->withInput($request->only('username'))->withErrors([
                'username' => 'Akses portal web khusus untuk Guru dan Administrator. Siswa dapat menggunakan aplikasi mobile JosBook.',
            ]);
        }

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($rateLimitKey, 60);

            return back()->withInput($request->only('username'))->withErrors([
                'username' => 'Username, NIP, email, atau kata sandi salah.',
            ]);
        }

        $user = Auth::user();

        // Perbarui waktu login terakhir di database
        $user->terakhir_login_at = now();
        $user->save();

        $request->session()->regenerate();

        if ($user->wajib_ganti_password) {
            return redirect()->route('ganti-password');
        }

        // Arahkan ke halaman masing-masing sesuai peran akun yang login
        if ($user->peran === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('guru.beranda');
    }

    private function redirectLoginTerkunci(Request $request, string $rateLimitKey): RedirectResponse
    {
        $detikTersisa = max(RateLimiter::availableIn($rateLimitKey), 1);

        return back()->withInput($request->only('username'))->withErrors([
            'username' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$detikTersisa} detik.",
        ]);
    }

    /**
     * Logout pengguna.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Tampilkan halaman pendaftaran akun (DAFTAR (1).png).
     */
    public function showDaftar()
    {
        if (Auth::check()) {
            return Auth::user()->peran === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('guru.beranda');
        }

        return view('login-guru-dan-admin.daftar');
    }

    /**
     * Proses pendaftaran akun guru dan administrator.
     */
    public function daftar(Request $request)
    {
        $emailInput = $request->input('email');
        if (is_string($emailInput)) {
            $request->merge(['email' => Str::lower(trim($emailInput))]);
        }

        $identitasMaxLength = $request->input('peran') === 'guru' ? 30 : 50;
        $identitasRules = ['required', 'string', 'max:'.$identitasMaxLength];
        if ($request->input('peran') === 'admin') {
            $identitasRules[] = 'unique:akun_pengguna,username';
        }

        $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:120', 'unique:akun_pengguna,email'],
            'identitas' => $identitasRules,
            'peran' => ['required', 'in:admin,guru'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email resmi kedinasan/sekolah wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'identitas.required' => 'Nomor identitas (NIP / Username) wajib diisi.',
            'identitas.unique' => 'NIP / Username ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($request->peran === 'admin') {
            $rateLimitKey = 'admin-registration-code:'.$request->ip();
            if (RateLimiter::tooManyAttempts($rateLimitKey, 3)) {
                abort(429, 'Terlalu banyak percobaan kode pendaftaran administrator. Coba lagi satu menit.');
            }
            RateLimiter::hit($rateLimitKey, 60);

            $kodeRahasia = config('auth.admin_registration_code');
            $kodeDiberikan = $request->input('admin_registration_code');
            $kodeCocok = is_string($kodeRahasia)
                && $kodeRahasia !== ''
                && is_string($kodeDiberikan)
                && hash_equals($kodeRahasia, $kodeDiberikan);

            if (! $kodeCocok) {
                CatatanAktivitas::create([
                    'pengguna_id' => null,
                    'peran' => 'guest',
                    'aksi' => 'kode_pendaftaran_admin_salah',
                    'keterangan' => 'Percobaan pendaftaran administrator menggunakan kode yang tidak valid.',
                    'objek_tipe' => 'akun',
                    'objek_id' => null,
                    'alamat_ip' => $request->ip(),
                ]);

                $pesan = is_string($kodeRahasia) && $kodeRahasia !== ''
                    ? 'Kode pendaftaran administrator tidak valid.'
                    : 'Pendaftaran administrator belum tersedia karena kode rahasia belum dikonfigurasi.';

                return back()
                    ->withInput($request->except('admin_registration_code'))
                    ->withErrors(['admin_registration_code' => $pesan]);
            }
        }

        $pengguna = DB::transaction(function () use ($request) {
            $email = Str::lower(trim($request->email));
            $guruId = null;

            if ($request->peran === 'guru') {
                $nip = trim($request->identitas);
                $guru = GuruBiodata::where('nip', $nip)->lockForUpdate()->first();
                if (! $guru) {
                    throw ValidationException::withMessages([
                        'identitas' => 'Data tidak ditemukan atau belum dapat didaftarkan. Hubungi admin sekolah.',
                    ]);
                }

                $akunSudahAda = Pengguna::where(function ($query) use ($guru, $nip) {
                    $query->where('guru_id', $guru->id)->orWhere('username', $nip);
                })->exists();
                if ($akunSudahAda) {
                    throw ValidationException::withMessages([
                        'identitas' => 'NIP ini sudah memiliki akun.',
                    ]);
                }

                $emailResmi = Str::lower(trim((string) $guru->email));
                if (
                    $emailResmi === ''
                    || filter_var($emailResmi, FILTER_VALIDATE_EMAIL) === false
                    || ! hash_equals($emailResmi, $email)
                ) {
                    throw ValidationException::withMessages([
                        'identitas' => 'Data tidak ditemukan atau belum dapat didaftarkan. Hubungi admin sekolah.',
                    ]);
                }

                if (Pengguna::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    throw ValidationException::withMessages([
                        'email' => 'Email resmi guru sudah digunakan oleh akun lain.',
                    ]);
                }

                $guruId = $guru->id;
            }

            // Simpan akun pengguna ke tabel akun_pengguna
            $pengguna = Pengguna::create([
                'peran' => $request->peran,
                'username' => trim($request->identitas),
                'nama' => trim($request->nama),
                'email' => $email,
                'password' => Hash::make($request->password),
                'aktif' => $request->peran === 'admin',
                'guru_id' => $guruId,
                'wajib_ganti_password' => false,
                'email_diverifikasi_at' => null,
            ]);

            CatatanAktivitas::create([
                'pengguna_id' => $pengguna->id,
                'peran' => $pengguna->peran,
                'aksi' => $pengguna->peran === 'guru' ? 'daftar_guru_mandiri' : 'daftar_admin_mandiri',
                'keterangan' => $pengguna->peran === 'guru'
                    ? 'Mendaftarkan akun guru secara mandiri; menunggu penugasan administrator.'
                    : 'Mendaftarkan akun administrator dengan kode pendaftaran.',
                'objek_tipe' => 'akun',
                'objek_id' => $pengguna->id,
                'alamat_ip' => $request->ip(),
            ]);

            return $pengguna;
        });

        return redirect()->route('login')->with(
            'success',
            $pengguna->peran === 'admin'
                ? 'Pendaftaran berhasil. Akun administrator sudah aktif dan dapat digunakan untuk login.'
                : 'Pendaftaran berhasil. Menunggu persetujuan admin.'
        );
    }

    /**
     * Tampilkan halaman reset kata sandi (Reset sandi.png).
     */
    public function showResetSandi()
    {
        return view('login-guru-dan-admin.reset-sandi');
    }

    public function showResetSandiAdmin(): View
    {
        $kodeRahasia = config('auth.admin_registration_code');
        $fiturTersedia = is_string($kodeRahasia) && $kodeRahasia !== '';

        return view('login-guru-dan-admin.reset-sandi-admin', compact('fiturTersedia'));
    }

    public function resetSandiAdmin(Request $request, BuatSandiSementara $buatSandiSementara): RedirectResponse
    {
        $rateLimitMenit = 'reset-sandi-admin-menit:'.$request->ip();
        $rateLimitJam = 'reset-sandi-admin-jam:'.$request->ip();

        if (
            RateLimiter::tooManyAttempts($rateLimitMenit, 3)
            || RateLimiter::tooManyAttempts($rateLimitJam, 10)
        ) {
            $this->catatGagalResetSandiAdmin($request);
            abort(429, 'Terlalu banyak percobaan reset sandi administrator. Coba lagi nanti.');
        }

        RateLimiter::hit($rateLimitMenit, 60);
        RateLimiter::hit($rateLimitJam, 3600);

        $kodeRahasia = config('auth.admin_registration_code');
        if (! is_string($kodeRahasia) || $kodeRahasia === '') {
            $this->catatGagalResetSandiAdmin($request);

            return back()->withInput($request->only('username'))->with('error', 'Fitur belum tersedia');
        }

        $kodeDiberikan = $request->input('admin_registration_code');
        if (! is_string($kodeDiberikan) || ! hash_equals($kodeRahasia, $kodeDiberikan)) {
            $this->catatGagalResetSandiAdmin($request);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['credentials' => 'Username atau kode tidak valid.']);
        }

        $username = $request->input('username');
        if (is_string($username)) {
            $request->merge(['username' => trim($username)]);
        }

        $validator = Validator::make($request->all(), [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($validator->fails()) {
            $this->catatGagalResetSandiAdmin($request);

            return back()
                ->withInput($request->only('username'))
                ->withErrors($validator);
        }

        $validated = $validator->validated();
        $pengguna = Pengguna::query()
            ->where('username', $validated['username'])
            ->where('peran', 'admin')
            ->first();

        if (! $pengguna) {
            $this->catatGagalResetSandiAdmin($request);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['credentials' => 'Username atau kode tidak valid.']);
        }

        DB::transaction(function () use ($request, $pengguna, $validated, $buatSandiSementara): void {
            $buatSandiSementara->simpan($pengguna, $validated['password'], false);

            CatatanAktivitas::query()->create([
                'pengguna_id' => $pengguna->id,
                'peran' => 'admin',
                'aksi' => 'reset_sandi_admin_mandiri',
                'keterangan' => 'Administrator mereset sandi akunnya sendiri menggunakan kode sekolah.',
                'objek_tipe' => 'akun_pengguna',
                'objek_id' => $pengguna->id,
                'alamat_ip' => $request->ip(),
            ]);
        });

        return redirect()->route('login')
            ->with('success', 'Sandi berhasil direset. Silakan masuk dengan sandi baru.');
    }

    private function catatGagalResetSandiAdmin(Request $request): void
    {
        CatatanAktivitas::query()->create([
            'pengguna_id' => null,
            'peran' => 'guest',
            'aksi' => 'reset_sandi_admin_gagal',
            'keterangan' => 'Percobaan reset sandi administrator mandiri gagal.',
            'objek_tipe' => 'akun',
            'objek_id' => null,
            'alamat_ip' => $request->ip(),
        ]);
    }
}

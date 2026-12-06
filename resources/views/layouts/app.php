<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if(Auth::check())
        <meta name="batch-import-url" content="{{ Auth::user()->peran === 'guru' ? route('guru.import.save-batch') : route('admin.import.save-batch') }}">
    @endif
    <meta name="app-base-url" content="{{ url('/') }}">
    <title>@yield('title', 'JosBook — Portal Akademik')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/josbook-logo.png') }}?v=2">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/josbook-logo.png') }}?v=2">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/josbook.css') }}?v={{ file_exists(public_path('css/josbook.css')) ? filemtime(public_path('css/josbook.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/josbook-admin-modern.css') }}?v={{ file_exists(public_path('css/josbook-admin-modern.css')) ? filemtime(public_path('css/josbook-admin-modern.css')) : time() }}">
    <style>a.btn,a.btn:hover{text-decoration:none}</style>
    @stack('styles')
</head>
<body>

<div class="app">
    {{-- SIDEBAR JOSBOOK --}}
    <aside class="josbook-sidebar">
        <!-- Bagian Atas: Logo & Navigasi -->
        <div class="josbook-sidebar-content">
            <!-- Logo & Header -->
            <div class="josbook-sidebar-brand">
                <div class="josbook-sidebar-logo">
                    <img src="{{ asset('images/josbook-logo.png') }}" alt="Logo JosBook" width="48" height="48">
                </div>
                <div class="josbook-sidebar-brand-text">
                    <div class="josbook-sidebar-brand-title">
                        <h1 class="text-xl font-bold tracking-tight leading-tight">JosBook</h1>
                        <span class="josbook-sidebar-badge">v2.0</span>
                    </div>
                    <p class="text-[10px] tracking-wider uppercase font-medium">Portal Akademik</p>
                </div>
            </div>

            <!-- Daftar Menu Navigasi -->
            @php
                $aksesGuruMenu = Auth::check() && Auth::user()->peran === 'guru'
                    ? app(\App\Services\AksesGuru::class)
                    : null;
                $guruMenuMapel = $aksesGuruMenu?->adalahGuruMapel(Auth::user());
                $guruMenuWali = $aksesGuruMenu?->adalahWali(Auth::user());
            @endphp
            @if(Auth::check() && Auth::user()->peran === 'admin')
            {{-- ── MENU ADMIN ── --}}
            <nav class="josbook-sidebar-nav" aria-label="Menu admin">
                <div class="sidebar-section-title">Menu Utama</div>

                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}" data-menu="dashboard">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('admin.data-siswa') }}" class="{{ request()->routeIs('admin.data-siswa*') ? 'on' : '' }}" data-menu="siswa">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0112 20.055a11.952 11.952 0 01-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                    <span>Data Siswa</span>
                </a>

                <a href="{{ route('admin.import') }}" class="{{ (request()->routeIs('admin.import*') || request()->routeIs('admin.import-data*')) ? 'on' : '' }}" data-menu="import-data">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Import Data</span>
                </a>

                <div class="sidebar-section-title">Akademik & Siswa</div>

                <a href="{{ route('admin.kenaikan-mutasi', ['tab' => 'kenaikan']) }}" class="{{ request()->routeIs('admin.kenaikan-mutasi*', 'admin.kenaikan-kelas*', 'admin.mutasi-siswa*') ? 'on' : '' }}" data-menu="kenaikan-mutasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                    <span>Kenaikan &amp; Mutasi</span>
                </a>

                <a href="{{ route('admin.alumni') }}" class="{{ request()->routeIs('admin.alumni*', 'admin.pelacakan-alumni*') ? 'on' : '' }}" data-menu="alumni">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 011.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path></svg>
                    <span>Alumni</span>
                </a>

                <a href="{{ route('admin.guru-master', ['tab' => 'guru']) }}" class="{{ request()->routeIs('admin.guru-master*', 'admin.data-guru*', 'admin.master-kelas*', 'admin.master-mapel*') ? 'on' : '' }}" data-menu="guru-master">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    <span>Guru &amp; Master</span>
                </a>

                <div class="sidebar-section-title">Laporan & Pengaturan</div>

                <a href="{{ route('admin.laporan') }}" class="{{ request()->routeIs('admin.laporan*', 'admin.cek-kualitas-data*') ? 'on' : '' }}" data-menu="laporan">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>Laporan</span>
                </a>

                <a href="{{ route('admin.setting') }}" class="{{ request()->routeIs('admin.setting*', 'admin.log-aktivitas*', 'admin.sampah*') ? 'on' : '' }}" data-menu="setting">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span>Setting</span>
                </a>
            </nav>
            @else
            {{-- ── MENU GURU ── --}}
            <nav class="josbook-sidebar-nav" aria-label="Menu guru">
                <div class="sidebar-section-title">Menu Utama</div>

                <a href="{{ route('guru.beranda') }}" class="{{ request()->routeIs('guru.beranda') ? 'on' : '' }}" data-menu="beranda">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                    <span>Beranda</span>
                </a>

                @if($guruMenuMapel || $guruMenuWali)
                    <a href="{{ route($guruMenuMapel ? 'guru.data-siswa' : 'guru.data-siswa.wali') }}" class="{{ request()->routeIs('guru.data-siswa*') ? 'on' : '' }}" data-menu="siswa">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0112 20.055a11.952 11.952 0 01-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                        <span>Data Siswa</span>
                    </a>
                @endif

                <div class="sidebar-section-title">Akademik & Kelas</div>

                @if($guruMenuMapel && ! $guruMenuWali)
                    <a href="{{ route('guru.input-nilai-mapel') }}" class="{{ request()->routeIs('guru.input-nilai-mapel*') ? 'on' : '' }}" data-menu="input-nilai">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        <span>Input Nilai Mapel</span>
                    </a>
                @endif

                @if($guruMenuMapel || $guruMenuWali)
                    <a href="{{ route('guru.import-data') }}" class="{{ (request()->routeIs('guru.import-data*', 'guru.import-nilai*', 'guru.import-ketidakhadiran*', 'guru.import-ekskul*') || ($guruMenuMapel && $guruMenuWali && request()->routeIs('guru.input-nilai-mapel*'))) ? 'on' : '' }}" data-menu="import-data">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <span>Import Data</span>
                    </a>
                @endif

                @if($guruMenuWali)
                    <a href="{{ route('guru.kenaikan-mutasi', ['tab' => 'kenaikan']) }}" class="{{ request()->routeIs('guru.kenaikan-mutasi*', 'guru.kenaikan-kelas*') ? 'on' : '' }}" data-menu="kenaikan">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                        <span>Kenaikan Kelas</span>
                    </a>
                @endif

                <div class="sidebar-section-title">Pengaturan</div>

                <a href="{{ route('guru.setting') }}" class="{{ request()->routeIs('guru.setting*', 'guru.log-aktivitas*') ? 'on' : '' }}" data-menu="setting">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924-1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 001.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span>Setting</span>
                </a>
            </nav>
            @endif
        </div>

        @php
            $userName = Auth::user()->nama ?? Auth::user()->username ?? 'Pengguna';
            $words = explode(' ', trim($userName));
            $initials = count($words) >= 2 
                ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1)) 
                : strtoupper(substr($userName, 0, 2));
            $userRole = Auth::user()->peran ?? 'admin';
            $roleLabel = $userRole === 'admin'
                ? 'Akses penuh'
                : ($guruMenuMapel && $guruMenuWali ? 'Guru Mapel & Wali Kelas' : ($guruMenuWali ? 'Wali Kelas' : ($guruMenuMapel ? 'Guru Mapel' : 'Guru')));
        @endphp

        <!-- Bagian Bawah: Profile User -->
        <div class="josbook-sidebar-footer">
            <button type="button" class="josbook-sidebar-user" id="user-tombol" aria-haspopup="true" aria-expanded="false" onclick="toggleUserMenu()">
                <span class="josbook-sidebar-avatar" data-sidebar-initials>{{ $initials }}</span>
                <span class="josbook-sidebar-user-text">
                    <strong data-sidebar-name>{{ $userName }}</strong>
                    <small data-sidebar-role>{{ $roleLabel }}</small>
                </span>
                <svg class="josbook-sidebar-chevron" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
            <div class="user-menu" id="user-menu" hidden>
                <form method="POST" action="{{ route('logout') }}" style="margin:0">
                    @csrf
                    <button type="submit" id="btn-keluar">
                        <svg style="width:16px;height:16px;opacity:0.7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main content --}}
    <main class="mn">
        {{-- Top Utility Bar --}}
        <div class="admin-topbar">
            <div class="admin-topbar-left">
                <div class="admin-topbar-status">
                    <span class="admin-topbar-pulse"></span>
                    <span class="admin-topbar-status-text">Sistem JosBook Online</span>
                </div>
            </div>
            <div class="admin-topbar-right">
                <div class="admin-topbar-date">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
                @if(Auth::check())
                    <span class="admin-topbar-pill {{ Auth::user()->peran === 'admin' ? 'admin' : 'guru' }}">
                        {{ Auth::user()->peran === 'admin' ? '🛡️ Administrator' : '🎓 Pendidik' }}
                    </span>
                @endif
            </div>
        </div>

        @yield('content')
    </main>
</div>

@php
    $toastNotifications = [];
    foreach (['error', 'success', 'info'] as $type) {
        $message = session($type);
        if (is_string($message) && trim($message) !== '') {
            $toastNotifications[] = ['type' => $type, 'message' => $message];
        }
    }

    $validationMessage = isset($errors) ? $errors->first() : null;
    if (filled($validationMessage)) {
        $isStudentForm = request()->routeIs('admin.data-siswa')
            && (request()->query('panel') === 'form' || old('_form_panel') === '1');

        if ($isStudentForm) {
            $formMode = old('_form_mode', request()->query('mode', 'create'));
            $action = $formMode === 'edit' ? 'diperbarui' : 'ditambahkan';
            $validationMessage = "Data siswa gagal {$action}: {$validationMessage}";
        }

        if (! in_array($validationMessage, array_column($toastNotifications, 'message'), true)) {
            $toastNotifications[] = ['type' => 'error', 'message' => $validationMessage];
        }
    }
@endphp
<div id="ts" role="status" aria-live="polite" aria-atomic="true"></div>

<dialog
    id="josbook-confirm-dialog"
    class="josbook-confirm-dialog"
    aria-modal="true"
    aria-labelledby="josbook-confirm-title"
    aria-describedby="josbook-confirm-message"
>
    <div class="josbook-confirm-card">
        <div class="josbook-confirm-content">
            <div class="josbook-confirm-icon" data-confirm-icon aria-hidden="true"></div>
            <div class="josbook-confirm-copy">
                <h2 id="josbook-confirm-title" data-confirm-title>Konfirmasi tindakan</h2>
                <p id="josbook-confirm-message" data-confirm-message></p>
            </div>
        </div>
        <div class="josbook-confirm-actions">
            <button type="button" class="josbook-confirm-cancel" data-confirm-cancel>Batal</button>
            <button type="button" class="josbook-confirm-submit" data-confirm-submit data-variant="danger">Konfirmasi</button>
        </div>
    </div>
</dialog>

<script>
function toggleUserMenu(){
    var btn = document.getElementById('user-tombol');
    var menu = document.getElementById('user-menu');
    if (!menu) return;
    var isHidden = menu.hasAttribute('hidden');
    if (isHidden) {
        menu.removeAttribute('hidden');
        if (btn) btn.setAttribute('aria-expanded', 'true');
    } else {
        menu.setAttribute('hidden', '');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    }
}

document.addEventListener('click', function(e){
    var menu = document.getElementById('user-menu');
    var btn = document.getElementById('user-tombol');
    if (menu && !menu.hasAttribute('hidden') && !menu.contains(e.target) && btn && !btn.contains(e.target)) {
        menu.setAttribute('hidden', '');
        if (btn) btn.setAttribute('aria-expanded', 'false');
    }
});

</script>

<script src="{{ asset('js/xlsx.full.min.js') }}"></script>
<script src="{{ asset('js/josbook-excel.js') }}?v={{ file_exists(public_path('js/josbook-excel.js')) ? filemtime(public_path('js/josbook-excel.js')) : time() }}"></script>
<script src="{{ asset('js/josbook-confirm.js') }}?v={{ file_exists(public_path('js/josbook-confirm.js')) ? filemtime(public_path('js/josbook-confirm.js')) : time() }}"></script>
<script src="{{ asset('js/josbook-password-toggle.js') }}?v={{ file_exists(public_path('js/josbook-password-toggle.js')) ? filemtime(public_path('js/josbook-password-toggle.js')) : time() }}" defer></script>
@stack('scripts')
<script>
(function () {
    const queue = [];
    let active = false;

    function showNext() {
        if (active || queue.length === 0) return;

        const container = document.getElementById('ts');
        if (!container) return;

        const notification = queue.shift();
        active = true;
        container.textContent = notification.message;
        container.dataset.type = notification.type;
        container.setAttribute('role', notification.type === 'error' ? 'alert' : 'status');
        container.setAttribute('aria-live', notification.type === 'error' ? 'assertive' : 'polite');
        container.style.display = 'block';
        container.classList.remove('toast-visible');
        void container.offsetWidth;
        container.classList.add('toast-visible');

        window.setTimeout(function () {
            container.classList.remove('toast-visible');
            container.style.display = 'none';
            container.textContent = '';
            container.removeAttribute('data-type');
            container.setAttribute('role', 'status');
            container.setAttribute('aria-live', 'polite');
            active = false;
            showNext();
        }, notification.duration);
    }

    window.toast = function (message, duration, type) {
        if (typeof message !== 'string' || message.trim() === '') return;

        queue.push({
            message: message.trim(),
            duration: Number.isFinite(duration) && duration > 0 ? duration : 2500,
            type: ['success', 'error', 'info'].includes(type) ? type : 'info',
        });
        showNext();
    };
})();
@foreach($toastNotifications as $notification)
window.toast(@json($notification['message']), 4500, @json($notification['type']));
@endforeach
</script>
</body>
</html>
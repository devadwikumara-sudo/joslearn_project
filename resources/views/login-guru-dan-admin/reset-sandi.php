<!DOCTYPE html>
<html lang="id" class="jb-reset-page">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset Kata Sandi — JosBook SMA Negeri 1 Rejoso</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/josbook.css') }}">
    <link rel="stylesheet" href="{{ asset('css/josbook-auth-modern.css') }}?v={{ file_exists(public_path('css/josbook-auth-modern.css')) ? filemtime(public_path('css/josbook-auth-modern.css')) : time() }}">
</head>
<body>

    <!-- Full-Screen Viewport Locked to 1 Page (Open Frameless Layout) -->
    <div class="jb-edu-viewport">
        <div class="jb-edu-container">

            <!-- Top Header: School Brand & Portal Badge -->
            <header class="jb-edu-header">
                <div class="jb-edu-brand">
                    <div class="jb-edu-brand-logo">
                        <img src="{{ asset('images/josbook-logo.png') }}" alt="Logo JosBook">
                    </div>
                    <div class="jb-edu-brand-info">
                        <span class="jb-edu-brand-title">JOSBOOK</span>
                        <span class="jb-edu-brand-subtitle">SMA NEGERI 1 REJOSO NGANJUK</span>
                    </div>
                </div>

                <div class="jb-edu-portal-badge">
                    <span class="dot"></span>
                    <span>PORTAL BUKU INDUK DIGITAL</span>
                </div>
            </header>

            <!-- Main Stage (Open Frameless Left Aligned) -->
            <main class="jb-edu-stage">
                <div class="jb-edu-open-panel jb-reset-panel">

                    <!-- Kicker / Tag -->
                    <div class="jb-edu-kicker">
                        <span class="dot"></span>
                        <span>PEMULIHAN AKSES AKUN</span>
                    </div>

                    <h1 class="jb-edu-title">Reset Kata Sandi</h1>
                    <p class="jb-edu-subtitle">Hubungi admin sekolah untuk reset kata sandi.</p>

                    <ol class="jb-reset-steps">
                        <li>
                            <span class="jb-reset-step-number">1</span>
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a4 4 0 0 1-4 4H7l-4 2V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/><path d="M8 10h8M8 14h5"/></svg>
                            <span>Hubungi admin atau operator sekolah.</span>
                        </li>
                        <li>
                            <span class="jb-reset-step-number">2</span>
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/></svg>
                            <span>Admin memberikan sandi sementara.</span>
                        </li>
                        <li>
                            <span class="jb-reset-step-number">3</span>
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <span>Masuk dengan sandi sementara, lalu buat sandi baru.</span>
                        </li>
                    </ol>

                    <div class="jb-reset-actions">
                        <a class="jb-edu-btn jb-reset-action jb-reset-action-primary" href="{{ route('login') }}">Kembali ke Halaman Login</a>
                        <a class="jb-reset-action jb-reset-action-secondary" href="{{ route('reset-sandi-admin') }}">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            Administrator? Reset dengan kode sekolah
                        </a>
                        <p class="jb-reset-admin-note">Khusus akun administrator.</p>
                    </div>

                </div>
            </main>

            <!-- Bottom Footer: Accreditation & Copyright -->
            <footer class="jb-edu-footer">
                <span>&copy; 2026 SMA Negeri 1 Rejoso Nganjuk &bull; Hak Cipta Dilindungi</span>
                <div class="jb-edu-footer-badges">
                    <span class="jb-edu-footer-badge">Terakreditasi A</span>
                    <span class="jb-edu-footer-badge">Kurikulum Merdeka</span>
                    <span class="jb-edu-footer-badge">Dapodik Terintegrasi</span>
                </div>
            </footer>

        </div>
    </div>

</body>
</html>

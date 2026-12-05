<!DOCTYPE html>
<html lang="id">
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
                <div class="jb-edu-open-panel">

                    <!-- Kicker / Tag -->
                    <div class="jb-edu-kicker">
                        <span class="dot"></span>
                        <span>PEMULIHAN AKSES AKUN</span>
                    </div>

                    <h1 class="jb-edu-title">Reset Kata Sandi</h1>
                    <p class="jb-edu-subtitle">Hubungi admin sekolah untuk reset kata sandi.</p>
                    <p class="jb-edu-footer-text" style="margin-top:12px">
                        <a href="{{ route('reset-sandi-admin') }}" style="font-size:12px">Administrator? Reset dengan kode sekolah</a>
                    </p>

                    <p class="jb-edu-footer-text">
                        <a href="{{ route('login') }}">&larr; Kembali ke Halaman Login</a>
                    </p>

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

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset Sandi Admin — JosBook SMA Negeri 1 Rejoso</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/josbook.css') }}">
    <link rel="stylesheet" href="{{ asset('css/josbook-auth-modern.css') }}?v={{ file_exists(public_path('css/josbook-auth-modern.css')) ? filemtime(public_path('css/josbook-auth-modern.css')) : time() }}">
</head>
<body>
    <div class="jb-edu-viewport">
        <div class="jb-edu-container">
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

            <main class="jb-edu-stage">
                <div class="jb-edu-open-panel">
                    <div class="jb-edu-kicker">
                        <span class="dot"></span>
                        <span>PEMULIHAN AKSES ADMINISTRATOR</span>
                    </div>
                    <h1 class="jb-edu-title">Reset Sandi Admin</h1>

                    @if(session('error'))
                        <p class="jb-edu-subtitle" role="alert">{{ session('error') }}</p>
                    @endif

                    @if($errors->any())
                        <div role="alert">
                            @foreach($errors->all() as $message)
                                <p class="jb-edu-subtitle">{{ $message }}</p>
                            @endforeach
                        </div>
                    @endif

                    @if($fiturTersedia)
                        <form method="POST" action="{{ route('reset-sandi-admin.post') }}">
                            @csrf
                            <div style="display:grid;gap:14px;max-width:440px">
                                <label>
                                    <span class="jb-edu-label">Username Administrator</span>
                                    <input class="jb-edu-input" name="username" type="text" value="{{ old('username') }}" autocomplete="username" maxlength="50" required>
                                </label>
                                <label>
                                    <span class="jb-edu-label">Kode Rahasia Sekolah</span>
                                    <input class="jb-edu-input" name="admin_registration_code" type="password" autocomplete="off" required>
                                </label>
                                <label>
                                    <span class="jb-edu-label">Sandi Baru</span>
                                    <input class="jb-edu-input" name="password" type="password" autocomplete="new-password" minlength="8" required>
                                </label>
                                <label>
                                    <span class="jb-edu-label">Konfirmasi Sandi Baru</span>
                                    <input class="jb-edu-input" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                                </label>
                                <button class="jb-edu-btn" type="submit">Reset Sandi</button>
                            </div>
                        </form>
                    @else
                        <p class="jb-edu-subtitle">Fitur belum tersedia</p>
                    @endif

                    <p class="jb-edu-footer-text" style="margin-top:16px">
                        <a href="{{ route('login') }}">&larr; Kembali ke Halaman Login</a>
                    </p>
                </div>
            </main>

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

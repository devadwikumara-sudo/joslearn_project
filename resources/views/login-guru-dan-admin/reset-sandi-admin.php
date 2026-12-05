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
                                    <input id="admin-registration-code" class="jb-edu-input" name="admin_registration_code" type="password" autocomplete="off" required>
                                </label>
                                <label>
                                    <span class="jb-edu-label">Sandi Baru</span>
                                    <div class="jb-edu-input-wrap">
                                        <input id="admin-new-password" class="jb-edu-input" name="password" type="password" autocomplete="new-password" minlength="8" required>
                                        <button class="jb-edu-input-icon clickable" type="button" aria-label="Tampilkan sandi baru" aria-controls="admin-new-password" aria-pressed="false" onclick="togglePassword('admin-new-password', this)">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                    </div>
                                </label>
                                <label>
                                    <span class="jb-edu-label">Konfirmasi Sandi Baru</span>
                                    <div class="jb-edu-input-wrap">
                                        <input id="admin-password-confirmation" class="jb-edu-input" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                                        <button class="jb-edu-input-icon clickable" type="button" aria-label="Tampilkan konfirmasi sandi baru" aria-controls="admin-password-confirmation" aria-pressed="false" onclick="togglePassword('admin-password-confirmation', this)">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </button>
                                    </div>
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
    <script>
        function togglePassword(id, button) {
            const input = document.getElementById(id);
            if (!input) {
                return;
            }

            const isVisible = input.type === 'password';
            input.type = isVisible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isVisible));
            button.setAttribute(
                'aria-label',
                isVisible
                    ? (id === 'admin-new-password' ? 'Sembunyikan sandi baru' : 'Sembunyikan konfirmasi sandi baru')
                    : (id === 'admin-new-password' ? 'Tampilkan sandi baru' : 'Tampilkan konfirmasi sandi baru')
            );
            button.innerHTML = isVisible
                ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>'
                : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
        }
    </script>
</body>
</html>

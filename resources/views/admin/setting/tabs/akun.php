@push('styles')
<style>
    .account-edit-dialog {
        position: fixed;
        inset: 0;
        width: calc(100vw - 40px);
        max-width: 520px;
        max-height: calc(100vh - 40px);
        margin: auto;
        padding: 0;
        overflow-y: auto;
        border: 0;
        background: transparent;
    }

    .account-edit-dialog::backdrop {
        background: rgba(9, 24, 43, 0.65);
        backdrop-filter: blur(6px);
    }
</style>
@endpush

<div class="card">
    @include('admin._sandi-sementara-modal')

    <div class="bar" style="margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #eef2f6">
        <div>
            <h3 style="margin:0;font-size:17px;color:var(--admin-text);display:flex;align-items:center;gap:8px">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                Manajemen Akun Pengguna &amp; Akses
            </h3>
            <p class="sub" style="margin:3px 0 0">Lihat data akun administrator dan tenaga pendidik yang terdaftar di JosBook</p>
        </div>
        <span class="sp"></span>
        <button class="btn a" onclick="document.getElementById('md-akun').style.display='flex'">+ Tambah Akun Baru</button>
    </div>

    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th style="width:200px">Username Akses</th>
                    <th>Nama Pengguna</th>
                    <th>Email</th>
                    <th style="width:140px">Peran (Role)</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                    <th style="width:110px;text-align:right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pengguna as $p)
                    <tr>
                        <td>
                            <code style="font-size:12.5px;font-weight:700;color:var(--admin-primary);padding:3px 8px;background:#eff6ff;border-radius:6px;border:1px solid #bfdbfe">{{ $p->username }}</code>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:8px">
                                <div style="width:30px;height:30px;border-radius:8px;background:{{ $p->peran === 'admin' ? '#eff6ff' : '#ecfdf5' }};color:{{ $p->peran === 'admin' ? 'var(--admin-primary)' : '#059669' }};display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;flex-shrink:0">
                                    {{ mb_strtoupper(mb_substr($p->nama ?: 'U', 0, 1)) }}
                                </div>
                                <b style="color:var(--admin-text);font-size:13.5px">{{ $p->nama }}</b>
                            </div>
                        </td>
                        <td>{{ $p->email ?: '-' }}</td>
                        <td>
                            <span class="bd {{ $p->peran === 'admin' ? '' : 'ok' }}" style="font-weight:700;font-size:11px">
                                {{ $p->peran === 'admin' ? '🛡 ADMIN' : '👨‍🏫 GURU' }}
                            </span>
                        </td>
                        <td>
                            <span class="bd {{ $p->aktif ? 'ok' : 'w' }}">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td>{{ $p->terakhir_login_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
                        <td style="text-align:right">
                            <div style="display:flex;justify-content:flex-end;align-items:center;gap:4px;flex-wrap:wrap">
                                <button type="button" class="btn o" style="padding:4px 8px;font-size:11.5px"
                                    onclick="document.getElementById('md-edit-akun-{{ $p->id }}').showModal()">Edit</button>
                                @if($p->id !== Auth::id())
                                    @if($p->peran === 'admin')
                                        <button type="button" class="btn o" style="padding:4px 8px;font-size:11.5px"
                                            onclick="document.getElementById('md-reset-sandi-akun-{{ $p->id }}').showModal()">Reset Sandi</button>
                                    @endif
                                    <button type="button" class="btn x" style="padding:4px 8px;font-size:11.5px"
                                        onclick="document.getElementById('md-hapus-akun-{{ $p->id }}').showModal()">🗑 Hapus</button>
                                @else
                                    <span class="bd" style="font-size:11px;background:#f1f5f9;color:var(--mu)">(Akun Anda)</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;color:var(--mu);padding:32px">
                            Tidak ada akun pengguna yang terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@foreach($pengguna as $p)
    @if($p->peran === 'admin' && $p->id !== Auth::id())
        <dialog id="md-reset-sandi-akun-{{ $p->id }}" class="account-edit-dialog">
            <div class="card" style="max-width:520px;width:100%;margin:auto;background:#fff;border-radius:18px;box-shadow:0 20px 40px -10px rgba(9,24,43,0.4);border:1px solid #dce5ef;padding:24px">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #eef2f6">
                    <div>
                        <h3 style="margin:0;font-size:17px;color:var(--admin-text)">Reset Sandi Admin</h3>
                        <p class="sub" style="margin:2px 0 0">Buat sandi sementara untuk {{ $p->username }}.</p>
                    </div>
                    <button type="button" class="btn x" onclick="document.getElementById('md-reset-sandi-akun-{{ $p->id }}').close()" style="padding:4px 8px;font-size:14px">✕</button>
                </div>
                <form method="POST" action="{{ route('admin.setting.akun.reset-sandi', $p->id) }}" data-account-dialog="md-reset-sandi-akun-{{ $p->id }}">
                    @csrf
                    <input type="hidden" name="_akun_reset_id" value="{{ $p->id }}">
                    <p class="sub">Akun akan diminta mengganti sandi sementara saat masuk kembali.</p>
                    @if($errors->has('current_password') && old('_akun_reset_id') == $p->id)
                        <div class="note err" role="alert" style="margin-bottom:14px">{{ $errors->first('current_password') }}</div>
                    @endif
                    <label for="current-password-reset-akun-{{ $p->id }}" style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Kata Sandi Admin yang Sedang Login *</label>
                    <input id="current-password-reset-akun-{{ $p->id }}" type="password" data-toggle-sandi name="current_password" autocomplete="current-password" autofocus style="width:100%" required>
                    <div class="bar" style="margin-top:20px;padding-top:14px;border-top:1px solid #eef2f6">
                        <span class="sp"></span>
                        <button type="button" class="btn o" onclick="document.getElementById('md-reset-sandi-akun-{{ $p->id }}').close()">Batal</button>
                        <button type="submit" class="btn a">Reset Sandi</button>
                    </div>
                </form>
            </div>
        </dialog>
    @endif
    <dialog id="md-edit-akun-{{ $p->id }}" class="account-edit-dialog">
        <div class="card" style="max-width:520px;width:100%;margin:auto;background:#fff;border-radius:18px;box-shadow:0 20px 40px -10px rgba(9,24,43,0.4);border:1px solid #dce5ef;padding:24px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #eef2f6">
                <div>
                    <h3 style="margin:0;font-size:17px;color:var(--admin-text)">Edit Akun Pengguna</h3>
                    <p class="sub" style="margin:2px 0 0">Perbarui data akun {{ $p->username }}</p>
                </div>
                <button type="button" class="btn x" onclick="document.getElementById('md-edit-akun-{{ $p->id }}').close()" style="padding:4px 8px;font-size:14px">✕</button>
            </div>

            <form method="POST" action="{{ route('admin.setting.akun.profil', $p->id) }}">
                @csrf
                @method('PUT')
                <div style="display:grid;gap:12px">
                    <div>
                        <label for="nama-akun-{{ $p->id }}" style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Nama Pengguna *</label>
                        <input id="nama-akun-{{ $p->id }}" type="text" name="nama" value="{{ $p->nama }}" maxlength="150" style="width:100%" required>
                    </div>
                    <div>
                        <label for="email-akun-{{ $p->id }}" style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Email *</label>
                        <input id="email-akun-{{ $p->id }}" type="email" name="email" value="{{ $p->email }}" maxlength="120" style="width:100%" required>
                    </div>
                    @if($p->peran === 'admin')
                        <div>
                            <label for="username-akun-{{ $p->id }}" style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Username *</label>
                            <input id="username-akun-{{ $p->id }}" type="text" name="username" value="{{ $p->username }}" maxlength="50" style="width:100%" required>
                        </div>
                        @if($p->id !== Auth::id())
                            <div>
                                <label for="current-password-akun-{{ $p->id }}" style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Konfirmasi Kata Sandi Admin</label>
                                <input id="current-password-akun-{{ $p->id }}" type="password" data-toggle-sandi name="current_password" autocomplete="current-password" style="width:100%">
                            </div>
                        @endif
                    @endif
                    @if($p->peran === 'guru')
                        <div>
                            <label for="status-akun-{{ $p->id }}" style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Status Akun Guru *</label>
                            <select id="status-akun-{{ $p->id }}" name="aktif" style="width:100%" required>
                                <option value="1" {{ $p->aktif ? 'selected' : '' }}>Aktif — guru dapat login</option>
                                <option value="0" {{ ! $p->aktif ? 'selected' : '' }}>Nonaktif — login dinonaktifkan</option>
                            </select>
                        </div>
                    @endif
                </div>

                <div class="bar" style="margin-top:20px;padding-top:14px;border-top:1px solid #eef2f6">
                    <span class="sp"></span>
                    <button type="button" class="btn o" onclick="document.getElementById('md-edit-akun-{{ $p->id }}').close()">Batal</button>
                    <button type="submit" class="btn a">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </dialog>

    @if($p->id !== Auth::id())
        <dialog id="md-hapus-akun-{{ $p->id }}" class="account-edit-dialog">
            <div class="card" style="max-width:520px;width:100%;margin:auto;background:#fff;border-radius:18px;box-shadow:0 20px 40px -10px rgba(9,24,43,0.4);border:1px solid #dce5ef;padding:24px">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #eef2f6">
                    <div>
                        <h3 style="margin:0;font-size:17px;color:var(--admin-text)">Hapus Akun</h3>
                        <p class="sub" style="margin:2px 0 0">Konfirmasi penghapusan akun</p>
                    </div>
                    <button type="button" class="btn x" onclick="document.getElementById('md-hapus-akun-{{ $p->id }}').close()" style="padding:4px 8px;font-size:14px">✕</button>
                </div>

                <p style="margin:0 0 14px;color:var(--admin-text-secondary)">Anda akan menghapus akun <b>{{ $p->username }}</b>. Tindakan ini tidak dapat dibatalkan.</p>

                @if($errors->has('current_password') && old('_akun_hapus_id') == $p->id)
                    <div class="note err" role="alert" style="margin-bottom:14px">{{ $errors->first('current_password') }}</div>
                @endif
                @if(session('error'))
                    <div class="note err" role="alert" style="margin-bottom:14px">{{ session('error') }}</div>
                @endif

                <form method="POST" action="{{ route('admin.setting.akun.hapus', $p->id) }}" data-account-dialog="md-hapus-akun-{{ $p->id }}">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="_akun_hapus_id" value="{{ $p->id }}">
                    <div>
                        <label for="current-password-hapus-akun-{{ $p->id }}" style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Kata sandi Anda untuk konfirmasi</label>
                        <input id="current-password-hapus-akun-{{ $p->id }}" type="password" data-toggle-sandi name="current_password" required autocomplete="current-password" autofocus style="width:100%;margin-top:6px">
                    </div>

                    <div class="bar" style="margin-top:20px;padding-top:14px;border-top:1px solid #eef2f6">
                        <span class="sp"></span>
                        <button type="button" class="btn o" onclick="document.getElementById('md-hapus-akun-{{ $p->id }}').close()">Batal</button>
                        <button type="submit" class="btn x">Hapus Akun</button>
                    </div>
                </form>
            </div>
        </dialog>
    @endif
@endforeach

<script>
(function () {
    const pendingDialogKey = 'josbook-setting-account-dialog';
    const hasAccountActionError = @json($errors->has('current_password') || session()->has('error'));
    const pendingDialogId = sessionStorage.getItem(pendingDialogKey);
    sessionStorage.removeItem(pendingDialogKey);

    if (pendingDialogId && hasAccountActionError) {
        const dialog = document.getElementById(pendingDialogId);

        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
            const passwordInput = dialog.querySelector('[name="current_password"]');

            if (passwordInput) {
                passwordInput.focus();
            }
        }
    }

    document.querySelectorAll('form[data-account-dialog]').forEach(function (form) {
        form.addEventListener('submit', function () {
            sessionStorage.setItem(pendingDialogKey, form.dataset.accountDialog);
        });
    });
})();
</script>

<div class="card" style="margin-top:16px">
    <div class="bar" style="margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #eef2f6">
        <div>
            <h3 style="margin:0;font-size:17px;color:var(--admin-text)">Akun Siswa Mobile</h3>
            <p class="sub" style="margin:3px 0 0">Data akun siswa yang terdaftar di aplikasi mobile JosBook</p>
        </div>
    </div>
    <div class="tw">
        <table>
            <thead>
                <tr>
                    <th>Nama Siswa</th>
                    <th>NISN</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Login Terakhir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($akunSiswa as $akun)
                    <tr>
                        <td>{{ $akun->siswa?->nama_lengkap ?? '-' }}</td>
                        <td><code>{{ $akun->username }}</code></td>
                        <td>{{ $akun->email ?: '-' }}</td>
                        <td><span class="bd {{ $akun->aktif ? 'ok' : 'w' }}">{{ $akun->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>{{ $akun->terakhir_login_at?->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center;color:var(--mu);padding:32px">Belum ada akun siswa mobile terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($akunSiswa->hasPages())
        <div style="margin-top:16px;display:flex;justify-content:center">
            {{ $akunSiswa->links() }}
        </div>
    @endif
</div>

{{-- MODAL TAMBAH AKUN --}}
<div id="md-akun" data-toggle-sandi-modal style="display:none;position:fixed;inset:0;background:rgba(9,24,43,0.65);backdrop-filter:blur(6px);z-index:999;align-items:center;justify-content:center;padding:20px">
    <div class="card" style="max-width:520px;width:100%;margin:auto;background:#fff;border-radius:18px;box-shadow:0 20px 40px -10px rgba(9,24,43,0.4);border:1px solid #dce5ef;padding:24px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;padding-bottom:12px;border-bottom:1px solid #eef2f6">
            <div>
                <h3 style="margin:0;font-size:17px;color:var(--admin-text)">Tambah Akun Pengguna</h3>
                <p class="sub" style="margin:2px 0 0">Buat akun untuk admin atau staf pengajar baru</p>
            </div>
            <button type="button" class="btn x" onclick="document.getElementById('md-akun').style.display='none'" style="padding:4px 8px;font-size:14px">✕</button>
        </div>

        <form method="POST" action="{{ route('daftar.post') }}">
            @csrf
            <div style="display:grid;gap:12px">
                <div>
                    <label style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Nama Lengkap *</label>
                    <input type="text" name="nama" style="width:100%" required placeholder="Nama lengkap staf / guru">
                </div>
                <div>
                    <label style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Username Login *</label>
                    <input type="text" name="username" style="width:100%" required placeholder="mis. budi_santoso">
                </div>
                <div>
                    <label style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Peran Akses (Role) *</label>
                    <select name="peran" style="width:100%">
                        <option value="guru">Guru (Akses Nilai, Kehadiran, &amp; Ekskul)</option>
                        <option value="admin">Administrator (Akses Penuh Sistem)</option>
                    </select>
                </div>
                <div>
                    <label style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">NIP (Khusus Guru)</label>
                    <input type="text" name="nip" style="width:100%" placeholder="Kosongkan jika bukan PNS/Guru">
                </div>
                <div>
                    <label style="font-size:11.5px;font-weight:700;color:var(--admin-text-secondary);text-transform:uppercase;letter-spacing:0.04em">Kata Sandi Sementara *</label>
                    <input type="password" data-toggle-sandi name="password" style="width:100%" required placeholder="Minimal 8 karakter">
                </div>
            </div>

            <div class="bar" style="margin-top:20px;padding-top:14px;border-top:1px solid #eef2f6">
                <span class="sp"></span>
                <button type="button" class="btn o" onclick="document.getElementById('md-akun').style.display='none'">Batal</button>
                <button type="submit" class="btn a">💾 Daftarkan Akun</button>
            </div>
        </form>
    </div>
</div>

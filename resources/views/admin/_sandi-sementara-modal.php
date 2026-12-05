@if(session('sandi_sementara'))
    <dialog
        id="josbook-sandi-sementara-dialog"
        class="josbook-sandi-dialog"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="josbook-sandi-sementara-title"
        aria-describedby="josbook-sandi-sementara-warning"
    >
        <div class="josbook-sandi-card">
            <div class="josbook-sandi-heading">
                <span class="josbook-sandi-icon" aria-hidden="true">✓</span>
                <div>
                    <h2 id="josbook-sandi-sementara-title">Sandi sementara berhasil dibuat</h2>
                    <p class="josbook-sandi-username">Username: <strong>{{ session('sandi_sementara.username') }}</strong></p>
                </div>
            </div>

            <div class="josbook-sandi-value">
                <span class="josbook-sandi-label">Sandi sementara</span>
                <code data-sandi-sementara-password tabindex="0" aria-label="Sandi sementara">{{ session('sandi_sementara.password') }}</code>
            </div>

            <p id="josbook-sandi-sementara-warning" class="josbook-sandi-warning">
                Sandi hanya ditampilkan sekali dan tidak dapat dilihat lagi setelah pop up ditutup. Sampaikan kepada pemilik akun melalui jalur yang aman.
            </p>

            <p class="josbook-sandi-status" data-sandi-sementara-status role="status" aria-live="polite"></p>

            <div class="josbook-sandi-actions">
                <button type="button" class="josbook-sandi-copy" data-sandi-sementara-copy>Salin sandi</button>
                <button type="button" class="josbook-sandi-close" data-sandi-sementara-close>Tutup</button>
            </div>
        </div>
    </dialog>

    @push('scripts')
        <script src="{{ asset('js/josbook-sandi-sementara.js') }}?v={{ file_exists(public_path('js/josbook-sandi-sementara.js')) ? filemtime(public_path('js/josbook-sandi-sementara.js')) : time() }}"></script>
    @endpush
@endif

(function () {
    var dialog = document.getElementById('josbook-sandi-sementara-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    var password = dialog.querySelector('[data-sandi-sementara-password]');
    var copyButton = dialog.querySelector('[data-sandi-sementara-copy]');
    var closeButton = dialog.querySelector('[data-sandi-sementara-close]');
    var status = dialog.querySelector('[data-sandi-sementara-status]');
    var copied = false;
    var closeWarningShown = false;

    function clearPassword() {
        password.textContent = '';
        var selection = window.getSelection();
        if (selection) {
            selection.removeAllRanges();
        }
    }

    function closeDialog() {
        clearPassword();
        if (dialog.open) {
            dialog.close();
        }

        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
    }

    function copyWithSelection() {
        var selection = window.getSelection();
        if (!selection || typeof document.execCommand !== 'function') {
            return false;
        }

        var range = document.createRange();
        range.selectNodeContents(password);
        selection.removeAllRanges();
        selection.addRange(range);
        try {
            return document.execCommand('copy');
        } finally {
            selection.removeAllRanges();
        }
    }

    copyButton.addEventListener('click', async function () {
        try {
            if (window.isSecureContext) {
                if (!navigator.clipboard || typeof navigator.clipboard.writeText !== 'function') {
                    throw new Error('Clipboard tidak tersedia.');
                }

                await navigator.clipboard.writeText(password.textContent);
            } else if (!copyWithSelection()) {
                throw new Error('Penyalinan tidak berhasil.');
            }

            copied = true;
            copyButton.setAttribute('data-copied', 'true');
            status.textContent = 'Tersalin';
        } catch (error) {
            status.textContent = 'Tidak dapat menyalin sandi. Silakan pilih sandi secara manual.';
        }
    });

    closeButton.addEventListener('click', function () {
        if (!copied && !closeWarningShown) {
            closeWarningShown = true;
            status.textContent = 'Sandi belum disalin. Klik sekali lagi untuk menutup.';
            return;
        }

        closeDialog();
    });

    dialog.addEventListener('cancel', function (event) {
        event.preventDefault();
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            event.preventDefault();
        }
    });

    dialog.addEventListener('close', clearPassword);

    window.addEventListener('pagehide', closeDialog);
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            closeDialog();
        }
    });

    dialog.showModal();
    copyButton.focus();
})();

(function () {
    const eyeOpen = '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>';
    const eyeClosed = '<path d="M3 3l18 18"/><path d="M10.58 10.58a2 2 0 0 0 2.83 2.83"/><path d="M9.88 5.09A10.94 10.94 0 0 1 12 5c7 0 10 7 10 7a17.25 17.25 0 0 1-4.1 4.9"/><path d="M6.61 6.61A10.94 10.94 0 0 0 2 12s3 7 10 7a10.94 10.94 0 0 0 4.42-.91"/>';

    function initializePasswordToggles() {
        const initializedInputs = [];
        const forms = new Set();
        const dialogs = new Set();
        const customDialogs = new Set();

        function setVisibility(input, button, icon, isVisible) {
            input.type = isVisible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isVisible));
            button.setAttribute('aria-label', isVisible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            icon.innerHTML = isVisible ? eyeClosed : eyeOpen;
        }

        function resetInput(input) {
            const wrapper = input.parentElement;
            const button = wrapper && wrapper.querySelector('.jb-pw-toggle');
            const icon = button && button.querySelector('svg');

            if (button && icon) {
                setVisibility(input, button, icon, false);
            } else {
                input.type = 'password';
            }
        }

        function clearDialogPasswords(dialog) {
            dialog.querySelectorAll('input[data-toggle-sandi]').forEach(function (input) {
                input.value = '';
                resetInput(input);
            });
        }

        document.querySelectorAll('input[type="password"][data-toggle-sandi]').forEach(function (input) {
            if (input.parentElement && input.parentElement.classList.contains('jb-pw-wrap')) {
                return;
            }

            const wrapper = document.createElement('span');
            wrapper.className = 'jb-pw-wrap';
            input.parentNode.insertBefore(wrapper, input);
            wrapper.appendChild(input);

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'jb-pw-toggle';
            button.setAttribute('aria-pressed', 'false');
            button.setAttribute('aria-label', 'Tampilkan kata sandi');
            button.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + eyeOpen + '</svg>';
            wrapper.appendChild(button);

            const icon = button.querySelector('svg');
            button.addEventListener('click', function () {
                setVisibility(input, button, icon, input.type === 'password');
            });

            initializedInputs.push(input);

            if (input.form) {
                forms.add(input.form);
            }

            const dialog = input.closest('dialog');
            if (dialog) {
                dialogs.add(dialog);
            }

            const customDialog = input.closest('[data-toggle-sandi-modal]');
            if (customDialog) {
                customDialogs.add(customDialog);
            }
        });

        forms.forEach(function (form) {
            form.addEventListener('submit', function () {
                initializedInputs.forEach(function (input) {
                    if (form.contains(input)) {
                        resetInput(input);
                    }
                });
            });
        });

        dialogs.forEach(function (dialog) {
            dialog.addEventListener('close', function () {
                clearDialogPasswords(dialog);
            });
        });

        customDialogs.forEach(function (dialog) {
            const observer = new MutationObserver(function () {
                if (window.getComputedStyle(dialog).display === 'none') {
                    clearDialogPasswords(dialog);
                }
            });

            observer.observe(dialog, {
                attributes: true,
                attributeFilter: ['class', 'hidden', 'style'],
            });
        });

        window.addEventListener('pagehide', function () {
            initializedInputs.forEach(resetInput);
        });
    }

    if (document.readyState === 'loading' || document.readyState === 'interactive') {
        document.addEventListener('DOMContentLoaded', initializePasswordToggles, { once: true });
    } else {
        initializePasswordToggles();
    }
})();

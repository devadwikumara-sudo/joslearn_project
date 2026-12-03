(function () {
    var dialog = document.getElementById('josbook-confirm-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    var title = dialog.querySelector('[data-confirm-title]');
    var message = dialog.querySelector('[data-confirm-message]');
    var icon = dialog.querySelector('[data-confirm-icon]');
    var cancelButton = dialog.querySelector('[data-confirm-cancel]');
    var submitButton = dialog.querySelector('[data-confirm-submit]');
    var pendingAction = null;
    var returnFocusTarget = null;
    var previousBodyOverflow = '';
    var bypassForm = null;
    var bypassClickTarget = null;
    var icons = {
        danger: '⚠',
        warning: '⚠',
        primary: '✓'
    };

    function openDialog(action, focusTarget) {
        if (dialog.open) {
            return false;
        }

        pendingAction = action;
        returnFocusTarget = focusTarget || document.activeElement;
        previousBodyOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        var source = action.element || action.form;
        var variant = source.getAttribute('data-confirm-variant');
        if (!Object.prototype.hasOwnProperty.call(icons, variant)) {
            variant = 'danger';
        }

        title.textContent = source.getAttribute('data-confirm-title') || 'Konfirmasi tindakan';
        message.textContent = source.getAttribute('data-confirm') || '';
        submitButton.textContent = source.getAttribute('data-confirm-ok') || 'Konfirmasi';
        submitButton.dataset.variant = variant;
        submitButton.disabled = false;
        icon.dataset.variant = variant;
        icon.textContent = icons[variant];

        dialog.showModal();
        cancelButton.focus();

        return true;
    }

    function closeDialog() {
        if (!dialog.open) {
            return;
        }

        dialog.close();
        document.body.style.overflow = previousBodyOverflow;

        var focusTarget = returnFocusTarget;
        pendingAction = null;
        returnFocusTarget = null;
        if (focusTarget && focusTarget.isConnected && typeof focusTarget.focus === 'function') {
            focusTarget.focus();
        }
    }

    function submitForm(form, submitter) {
        if (typeof form.requestSubmit === 'function') {
            bypassForm = form;
            try {
                if (submitter && submitter.form === form) {
                    form.requestSubmit(submitter);
                } else {
                    form.requestSubmit();
                }
            } finally {
                if (bypassForm === form) {
                    bypassForm = null;
                }
            }

            return;
        }

        if (submitter && submitter.name && !submitter.disabled) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = submitter.name;
            input.value = submitter.value;
            form.appendChild(input);
        }
        form.submit();
    }

    function runPendingAction() {
        var action = pendingAction;
        if (!action) {
            return;
        }

        submitButton.disabled = true;
        closeDialog();
        window.setTimeout(function () {
            submitButton.disabled = false;
        }, 600);

        if (action.type === 'submit') {
            submitForm(action.form, action.submitter);
            return;
        }

        if (action.element && action.element.isConnected) {
            bypassClickTarget = action.element;
            action.element.click();
            bypassClickTarget = null;
        }
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.matches || !form.matches('form[data-confirm]')) {
            return;
        }

        if (bypassForm === form) {
            bypassForm = null;
            return;
        }

        if (!form.dataset.confirm) {
            return;
        }

        if (openDialog({
            type: 'submit',
            form: form,
            submitter: event.submitter || null
        }, event.submitter || document.activeElement)) {
            event.preventDefault();
        }
    }, true);

    document.addEventListener('click', function (event) {
        var target = event.target.closest
            ? event.target.closest('button[data-confirm], a[data-confirm]')
            : null;
        if (!target || target === bypassClickTarget || target.disabled) {
            return;
        }

        if (target.form && target.form.hasAttribute('data-confirm')) {
            return;
        }

        if (openDialog({type: 'click', element: target}, target)) {
            event.preventDefault();
        }
    }, true);

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            closeDialog();
        }
    });

    dialog.addEventListener('cancel', function (event) {
        event.preventDefault();
        closeDialog();
    });

    dialog.addEventListener('keydown', function (event) {
        if (event.key !== 'Tab') {
            return;
        }

        var focusable = Array.from(dialog.querySelectorAll(
            'button:not(:disabled), a[href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])'
        ));
        if (focusable.length === 0) {
            event.preventDefault();
            return;
        }

        var first = focusable[0];
        var last = focusable[focusable.length - 1];
        if (event.shiftKey && (document.activeElement === first || !dialog.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    cancelButton.addEventListener('click', closeDialog);
    submitButton.addEventListener('click', runPendingAction);
})();

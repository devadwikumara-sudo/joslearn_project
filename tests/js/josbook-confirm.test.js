import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {dirname, resolve} from 'node:path';
import test from 'node:test';
import vm from 'node:vm';
import {fileURLToPath} from 'node:url';

const directory = dirname(fileURLToPath(import.meta.url));
const script = readFileSync(resolve(directory, '../../public/js/josbook-confirm.js'), 'utf8');

function createHarness() {
    const documentListeners = {};
    const dialogListeners = {};
    const timeoutCallbacks = [];
    const document = {
        activeElement: null,
        body: {style: {overflow: 'auto'}},
        addEventListener: (name, listener) => {
            documentListeners[name] = listener;
        },
        createElement: () => ({})
    };
    const makeButton = () => ({
        dataset: {},
        disabled: false,
        textContent: '',
        focus() {
            document.activeElement = this;
        },
        addEventListener(name, listener) {
            this.listeners = this.listeners || {};
            this.listeners[name] = listener;
        }
    });
    const cancelButton = makeButton();
    const submitButton = makeButton();
    const title = {textContent: ''};
    const message = {textContent: ''};
    const icon = {dataset: {}, textContent: ''};
    const dialog = {
        open: false,
        querySelector(selector) {
            return {
                '[data-confirm-title]': title,
                '[data-confirm-message]': message,
                '[data-confirm-icon]': icon,
                '[data-confirm-cancel]': cancelButton,
                '[data-confirm-submit]': submitButton
            }[selector];
        },
        querySelectorAll() {
            return [cancelButton, submitButton];
        },
        contains(element) {
            return element === cancelButton || element === submitButton;
        },
        addEventListener(name, listener) {
            dialogListeners[name] = listener;
        },
        showModal() {
            this.open = true;
        },
        close() {
            this.open = false;
        }
    };
    document.getElementById = id => id === 'josbook-confirm-dialog' ? dialog : null;

    const form = {
        dataset: {
            confirm: 'Hapus data ini?',
            confirmTitle: 'Hapus data?',
            confirmOk: 'Ya, hapus',
            confirmVariant: 'danger'
        },
        isConnected: true,
        matches: selector => selector === 'form[data-confirm]',
        hasAttribute: name => name === 'data-confirm',
        getAttribute(name) {
            const key = name.replace(/^data-/, '').replace(/-([a-z])/g, (_, letter) => letter.toUpperCase());
            return this.dataset[key] || null;
        },
        requestSubmit(submitter) {
            const event = {
                target: this,
                submitter: submitter || null,
                defaultPrevented: false,
                preventDefault() {
                    this.defaultPrevented = true;
                }
            };
            documentListeners.submit(event);
            if (!event.defaultPrevented) {
                this.submitted = true;
                this.submittedWith = submitter || null;
            }
        }
    };
    const submitter = {
        form,
        name: 'action',
        value: 'delete',
        isConnected: true,
        focus() {
            document.activeElement = this;
        }
    };

    vm.runInNewContext(script, {
        document,
        window: {
            setTimeout(callback) {
                timeoutCallbacks.push(callback);
            }
        }
    });

    return {
        cancelButton,
        dialog,
        dialogListeners,
        document,
        documentListeners,
        form,
        icon,
        message,
        submitButton,
        submitter,
        timeoutCallbacks,
        title
    };
}

function submitForm(harness) {
    const event = {
        target: harness.form,
        submitter: harness.submitter,
        defaultPrevented: false,
        preventDefault() {
            this.defaultPrevented = true;
        }
    };
    harness.documentListeners.submit(event);

    return event;
}

test('form confirmation can be cancelled without submitting and restores focus', () => {
    const harness = createHarness();
    const event = submitForm(harness);

    assert.equal(event.defaultPrevented, true);
    assert.equal(harness.dialog.open, true);
    assert.equal(harness.title.textContent, 'Hapus data?');
    assert.equal(harness.message.textContent, 'Hapus data ini?');
    assert.equal(harness.submitButton.textContent, 'Ya, hapus');
    assert.equal(harness.icon.dataset.variant, 'danger');
    assert.equal(harness.document.activeElement, harness.cancelButton);
    assert.equal(harness.document.body.style.overflow, 'hidden');

    harness.dialogListeners.cancel({preventDefault() {}});

    assert.equal(harness.dialog.open, false);
    assert.equal(harness.form.submitted, undefined);
    assert.equal(harness.document.body.style.overflow, 'auto');
    assert.equal(harness.document.activeElement, harness.submitter);
});

test('confirmation submits once with the original submitter and restores body scrolling', () => {
    const harness = createHarness();
    submitForm(harness);
    harness.submitButton.listeners.click();

    assert.equal(harness.dialog.open, false);
    assert.equal(harness.form.submitted, true);
    assert.equal(harness.form.submittedWith, harness.submitter);
    assert.equal(harness.document.body.style.overflow, 'auto');
    assert.equal(harness.submitButton.disabled, true);

    harness.timeoutCallbacks[0]();

    assert.equal(harness.submitButton.disabled, false);
});

test('tab focus stays in the dialog and clicking its backdrop cancels', () => {
    const harness = createHarness();
    submitForm(harness);
    harness.document.activeElement = harness.submitButton;
    const tabEvent = {
        key: 'Tab',
        shiftKey: false,
        defaultPrevented: false,
        preventDefault() {
            this.defaultPrevented = true;
        }
    };

    harness.dialogListeners.keydown(tabEvent);

    assert.equal(tabEvent.defaultPrevented, true);
    assert.equal(harness.document.activeElement, harness.cancelButton);

    harness.dialogListeners.click({target: harness.dialog});

    assert.equal(harness.dialog.open, false);
    assert.equal(harness.form.submitted, undefined);
    assert.equal(harness.document.body.style.overflow, 'auto');
});

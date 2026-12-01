import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {dirname, resolve} from 'node:path';
import test from 'node:test';
import vm from 'node:vm';
import {fileURLToPath} from 'node:url';

const directory = dirname(fileURLToPath(import.meta.url));
const view = readFileSync(resolve(directory, '../../resources/views/admin/data-siswa.php'), 'utf8');
const script = view.match(/@push\('scripts'\)\s*<script>\s*([\s\S]*?)\s*<\/script>/)?.[1];
const openBulkMovePanel = script?.match(/function openBulkMovePanel\(studentIds = null\) \{[\s\S]*?\n\}/)?.[0];

test('opening a row move selects only that student', () => {
    assert.ok(openBulkMovePanel);

    const checkboxes = [
        {value: '42', checked: false},
        {value: '43', checked: true}
    ];
    const modal = {
        classList: {add() {}},
        querySelector: () => ({focus() {}})
    };
    const document = {
        body: {style: {}},
        querySelectorAll: selector => selector === '.check-item' ? checkboxes : [],
        getElementById: id => id === 'bulk-move-modal' ? modal : null
    };
    const context = {document, updateSelectedActions() {}};

    vm.runInNewContext(openBulkMovePanel, context);
    context.openBulkMovePanel([42]);

    assert.deepEqual(checkboxes.map(checkbox => checkbox.checked), [true, false]);
});

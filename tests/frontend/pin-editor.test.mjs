import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    displayDate,
    existingImages,
    formatDateInput,
    imageFileError,
    parseDisplayDate,
    pinFormData,
} from '../../resources/js/lib/pin-editor.ts';

function photo(name, bytes = 1) {
    return new File([new Uint8Array(bytes)], name, { type: 'image/png' });
}

test('date input adds separators as you type and accepts pasted dates', () => {
    assert.equal(formatDateInput('1'), '1');
    assert.equal(formatDateInput('16'), '16/');
    assert.equal(formatDateInput('16/1'), '16/1');
    assert.equal(formatDateInput('16/11'), '16/11/');
    assert.equal(formatDateInput('16/11', true), '16/11');
    assert.equal(formatDateInput('16/11/2', true), '16/11/2');
    assert.equal(formatDateInput('16112026'), '16/11/2026');
    assert.equal(formatDateInput('16.11.2026'), '16/11/2026');
    assert.equal(formatDateInput('a16/11/20261'), '16/11/2026');
});

test('editor dates round-trip and reject invalid calendar days', () => {
    assert.equal(displayDate('2024-02-29'), '29/02/2024');
    assert.equal(parseDisplayDate(' 29/02/2024 '), '2024-02-29');

    for (const value of [
        '29/02/2025',
        '31/04/2026',
        '01/13/2026',
        '2026-01-01',
        '',
    ]) {
        assert.equal(parseDisplayDate(value), null);
    }
});

test('each file must be an image within the server size limit', () => {
    const limits = { max_images: 10, max_file_size_kb: 1 };
    const valid = photo('valid.png', 1024);
    const text = new File(['abc'], 'bad.txt', { type: 'text/plain' });

    assert.equal(imageFileError([valid], limits), '');
    assert.ok(imageFileError([], limits));
    assert.ok(imageFileError([valid, text], limits));
    assert.ok(imageFileError([valid, photo('large.png', 1025)], limits));
});

test('creating a pin submits trimmed metadata and files in cover order', () => {
    const files = [photo('cover.png'), photo('second.png')];
    const data = pinFormData(
        '  Coast  ',
        '2026-12-01',
        [7, 3],
        files.map((file) => ({ file })),
        false,
    );

    assert.deepEqual(Object.fromEntries(data), {
        title: 'Coast',
        date: '2026-12-01',
        'tags[0]': '7',
        'tags[1]': '3',
        'images[0]': files[0],
        'images[1]': files[1],
    });
});

test('editing skips removed photos and indexes only new files in the mixed order', () => {
    const images = existingImages({
        images: [3, 5, 8].map((id) => ({ id, url: `/${id}.png` })),
    });
    const first = photo('new-cover.png');
    const second = photo('other.png');
    const data = pinFormData(
        '',
        '2026-12-01',
        [],
        [{ file: first }, images[2], { file: second }, images[0]],
        true,
    );

    assert.equal(data.get('_method'), 'PUT');
    assert.equal(data.get('title'), '');
    assert.deepEqual(
        [0, 1, 2, 3].map((i) => data.get(`image_order[${i}]`)),
        ['new:0', '8', 'new:1', '3'],
    );
    assert.equal(data.get('images[0]'), first);
    assert.equal(data.get('images[1]'), second);
    assert.equal(data.has('images[2]'), false);
    assert.equal(data.has('tags[0]'), false);
});

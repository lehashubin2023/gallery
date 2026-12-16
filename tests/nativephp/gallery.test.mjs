import assert from 'node:assert/strict';
import {
    existsSync,
    mkdirSync,
    mkdtempSync,
    readFileSync,
    readdirSync,
    renameSync,
    rmSync,
    writeFileSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { DatabaseSync } from 'node:sqlite';
import { test } from 'node:test';
import { prepareGallery } from '../../docker/nativephp/gallery.mjs';

function setup(t) {
    const profile = mkdtempSync(join(tmpdir(), 'LocalGallery-'));
    const gallery = join(profile, 'Мои фото');
    const program = join(profile, 'Programs');
    const select = (path) =>
        writeFileSync(join(profile, 'gallery.path'), path, 'utf16le');
    const start = () => prepareGallery(profile, program);

    t.after(() => rmSync(profile, { recursive: true, force: true }));

    return { profile, gallery, select, start, program };
}

function createGallery(dir) {
    mkdirSync(dir, { recursive: true });
    const db = new DatabaseSync(join(dir, 'database.sqlite'));

    db.exec(
        "PRAGMA journal_mode=WAL; CREATE TABLE pins(id, title, date); CREATE TABLE images(pin_id, name, position); INSERT INTO images VALUES(1, 'photo.jpg', 1)",
    );

    return db;
}

test('installer selection survives updates and a disconnected drive never creates a second gallery', (t) => {
    const { profile, gallery, select, start } = setup(t);

    assert.equal(start(), null);
    mkdirSync(gallery);
    select(gallery);
    assert.equal(start(), gallery);
    assert.deepEqual(readdirSync(gallery).sort(), [
        'database.sqlite',
        'images',
    ]);
    assert.equal(existsSync(join(profile, 'gallery.path')), false);
    assert.equal(start(), gallery);
    renameSync(gallery, gallery + '-offline');
    assert.throws(start);
    assert.equal(existsSync(gallery), false);
});

test('legacy import includes committed WAL data, copies photos and leaves the originals', (t) => {
    const { profile, gallery, select, start } = setup(t);
    const old = createGallery(join(profile, 'database'));
    const photos = join(profile, 'storage', 'app', 'public');

    t.after(() => old.close());
    mkdirSync(photos, { recursive: true });
    writeFileSync(join(photos, 'photo.jpg'), 'original');
    mkdirSync(gallery);
    select(gallery);
    start();

    const db = new DatabaseSync(join(gallery, 'database.sqlite'));

    assert.equal(db.prepare('SELECT name FROM images').get().name, 'photo.jpg');
    db.close();
    assert.equal(
        readFileSync(join(gallery, 'images', 'photo.jpg'), 'utf8'),
        'original',
    );
    assert.equal(readFileSync(join(photos, 'photo.jpg'), 'utf8'), 'original');
    assert.equal(
        old.prepare('SELECT count(*) FROM images').get()['count(*)'],
        1,
    );
});

test('existing gallery takes precedence over old profile data', (t) => {
    const { profile, gallery, select, start } = setup(t);

    createGallery(join(profile, 'database')).close();
    createGallery(gallery).close();
    mkdirSync(join(gallery, 'images'));
    writeFileSync(join(gallery, 'images', 'photo.jpg'), 'chosen');
    select(gallery);
    assert.equal(start(), gallery);
    assert.equal(
        readFileSync(join(gallery, 'images', 'photo.jpg'), 'utf8'),
        'chosen',
    );
});

test('rejects program folder, unrelated files and foreign SQLite without committing settings', (t) => {
    const { profile, gallery, program, select, start } = setup(t);

    select(join(program, 'data'));
    assert.throws(start, /program directory/);
    mkdirSync(gallery);
    writeFileSync(join(gallery, 'note.txt'), 'keep');
    select(gallery);
    assert.throws(start);
    mkdirSync(join(gallery, 'images'));
    writeFileSync(join(gallery, 'database.sqlite'), 'foreign');
    assert.throws(start);
    assert.equal(existsSync(join(profile, 'settings.json')), false);
    assert.equal(readFileSync(join(gallery, 'note.txt'), 'utf8'), 'keep');
});

test('an incomplete legacy gallery leaves a clean destination for retry', (t) => {
    const { profile, gallery, select, start } = setup(t);

    createGallery(join(profile, 'database')).close();
    mkdirSync(gallery);
    select(gallery);
    assert.throws(start);
    assert.deepEqual(readdirSync(gallery), []);
    assert.equal(existsSync(join(profile, 'settings.json')), false);
});

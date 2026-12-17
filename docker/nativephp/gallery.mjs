import {
    accessSync,
    closeSync,
    constants,
    copyFileSync,
    mkdirSync,
    mkdtempSync,
    openSync,
    readFileSync,
    readdirSync,
    renameSync,
    rmSync,
    statSync,
    unlinkSync,
    writeFileSync,
} from 'node:fs';
import { basename, isAbsolute, join, relative, resolve, sep } from 'node:path';
import { DatabaseSync } from 'node:sqlite';

function exists(path) {
    // Do not mistake a permission error for a missing profile.
    return statSync(path, { throwIfNoEntry: false }) !== undefined;
}

function checkDatabase(file) {
    // Open for reading and writing without creating or truncating the file.
    closeSync(openSync(file, 'r+'));
    openGallery(file).close();
}

function openGallery(file) {
    const db = new DatabaseSync(file, { readOnly: true });

    try {
        db.prepare('SELECT id, title, date FROM pins LIMIT 0').all();
        db.prepare('SELECT pin_id, name, position FROM images LIMIT 0').all();

        return db;
    } catch {
        db.close();

        throw new Error('This database does not belong to LocalGallery.');
    }
}

function copyLegacyGallery(profile, directory) {
    const source = openGallery(join(profile, 'database', 'database.sqlite'));

    const staging = mkdtempSync(join(directory, '.import-'));

    try {
        const images = join(staging, 'images');

        mkdirSync(images);

        for (const { name } of source
            .prepare('SELECT DISTINCT name FROM images')
            .iterate()) {
            if (basename(name) !== name || name === '..' || name === '.') {
                throw new Error('Invalid image name in the old gallery.');
            }

            copyFileSync(
                join(profile, 'storage', 'app', 'public', name),
                join(images, name),
                constants.COPYFILE_EXCL,
            );
        }

        // Include committed writes still in the WAL and leave the old gallery intact.
        source.prepare('VACUUM INTO ?').run(join(staging, 'database.sqlite'));
        renameSync(images, join(directory, 'images'));
        renameSync(
            join(staging, 'database.sqlite'),
            join(directory, 'database.sqlite'),
        );
    } finally {
        source.close();
        rmSync(staging, { recursive: true, force: true });
    }
}

export function prepareGallery(profile, program) {
    const settings = join(profile, 'settings.json');
    const pending = join(profile, 'gallery.path');
    const configured = exists(settings);
    const legacy = join(profile, 'database');
    const hasProfile = () =>
        exists(legacy) || exists(join(profile, 'nativephp.json'));

    // Direct launches of win-unpacked have no installer selection.
    if (!configured && !exists(pending)) {
        const database = join(legacy, 'database.sqlite');

        if (hasProfile()) {
            checkDatabase(database);
        } else {
            mkdirSync(legacy);
            writeFileSync(database, '', { flag: 'wx' });
        }

        return null;
    }

    const directory = configured
        ? JSON.parse(readFileSync(settings, 'utf8')).gallery_path
        : readFileSync(pending, 'utf16le').replace(/^\uFEFF/, '');

    if (!isAbsolute(directory) || directory.startsWith('\\\\')) {
        throw new Error('Choose a local gallery folder.');
    }

    const child = relative(program, directory);

    if (!isAbsolute(child) && child !== '..' && !child.startsWith('..' + sep)) {
        throw new Error('Choose a folder outside the program directory.');
    }

    const database = join(directory, 'database.sqlite');
    const images = join(directory, 'images');

    accessSync(directory, constants.W_OK);

    if (!configured && readdirSync(directory).length === 0) {
        if (hasProfile()) {
            copyLegacyGallery(profile, directory);
        } else {
            mkdirSync(images);
            writeFileSync(database, '', { flag: 'wx' });
        }
    } else {
        checkDatabase(database);
        accessSync(images, constants.W_OK);

        if (!statSync(images).isDirectory()) {
            throw new Error('The gallery images folder is missing.');
        }
    }

    if (!configured) {
        const temp = settings + '.tmp';

        writeFileSync(
            temp,
            JSON.stringify({ gallery_path: resolve(directory) }),
        );
        renameSync(temp, settings);
        unlinkSync(pending);
    }

    return directory;
}

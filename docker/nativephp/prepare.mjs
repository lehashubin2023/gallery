// Adapt only the disposable copy installed by Composer in the build container.
import { copyFileSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const electron = 'vendor/nativephp/desktop/resources/electron';
const server = 'electron-plugin/dist/server';

function patch(file, changes) {
    const path = join(electron, file);
    let code = readFileSync(path, 'utf8');

    for (const [before, after] of changes) {
        if (code.split(before).length !== 2) {
            throw new Error(
                'Review NativePHP integration after dependency update: ' +
                    before,
            );
        }

        code = code.replace(before, () => after);
    }

    writeFileSync(path, code);
}

copyFileSync(
    join(import.meta.dirname, 'installer.nsh'),
    join(electron, 'build/installer.nsh'),
);

for (const name of ['gallery.mjs', 'runtime.mjs']) {
    copyFileSync(join(import.meta.dirname, name), join(electron, server, name));
}

patch('electron-builder.mjs', [
    ['executableName: fileName,', 'executableName: appName,'],
    ['nsis: {', "nsis: { oneClick: false, include: 'build/installer.nsh',"],
    ['extraMetadata: {', 'extraMetadata: { productName: appName,'],
]);

patch(server + '/php.js', [
    [
        "const databasePath = join(app.getPath('userData'), 'database');",
        `
import { galleryDirectory, galleryError, rebuildSearchIndex } from './runtime.mjs';
const gallery = galleryDirectory();
const databasePath = gallery ?? join(app.getPath('userData'), 'database');`,
    ],
    [
        'NATIVEPHP_DATABASE_PATH: databaseFile,',
        `NATIVEPHP_DATABASE_PATH: databaseFile,
        GALLERY_IMAGES_PATH: gallery ? join(gallery, 'images') : join(storagePath, 'app', 'public'),`,
    ],
    // Only prepareGallery may create a database, and only on first launch.
    [
        `    mkdirSync(databasePath, { recursive: true });
    try {
        statSync(databaseFile);
    }
    catch (_a) {
        writeFileSync(databaseFile, '');
    }`,
        '',
    ],
    // Gallery paths belong to the current profile, not to the app's cached config.
    ["['artisan', 'optimize']", "['artisan', 'optimize', '--except=config']"],
    [
        'if (shouldMigrateDatabase(store)) {',
        `
        const changed = store.get('gallery_database') !== databaseFile;
        if (changed || shouldMigrateDatabase(store)) {`,
    ],
    [
        "console.error('Failed to migrate database:', result.stderr.toString());",
        "galleryError('Database migration failed. ' + result.stderr.toString());",
    ],
    [
        'let serverPath;',
        `
        if (changed || !existsSync(join(storagePath, 'tntsearch', 'pins.index'))) {
            rebuildSearchIndex(storagePath, args => callPhpSync(args, phpOptions, phpIniSettings));
            store.set('gallery_database', databaseFile);
        }
        let serverPath;`,
    ],
]);

import { mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { app, dialog } from 'electron';
import { prepareGallery } from './gallery.mjs';

export function galleryError(message) {
    dialog.showErrorBox('LocalGallery', message);
    app.exit(1);

    throw new Error(message);
}

export function galleryDirectory() {
    try {
        return prepareGallery(
            app.getPath('userData'),
            dirname(process.execPath),
        );
    } catch (error) {
        galleryError(
            'Cannot open your gallery. Check the drive and folder permissions.\n\n' +
                error.message,
        );
    }
}

export function rebuildSearchIndex(storage, run) {
    const index = join(storage, 'tntsearch');

    mkdirSync(index, { recursive: true });

    const result = run(['artisan', 'tntsearch:import', 'App\\Models\\Pin']);

    if (result.status !== 0) {
        galleryError(
            'Could not rebuild the search index. ' + result.stderr.toString(),
        );
    }
}

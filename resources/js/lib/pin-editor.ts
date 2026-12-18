import type { DraftImage, PinDetails, UploadLimits } from '@/types/gallery';

export function localDate() {
    const now = new Date();

    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
}
export function displayDate(value: string) {
    const [year, month, day] = value.split('-');

    return year && month && day ? `${day}/${month}/${year}` : value;
}
export function formatDateInput(value: string, deleting = false) {
    const digits = value.replace(/\D/g, '').slice(0, 8);
    const formatted = digits.replace(/^(\d{2})(\d{2})?/, (_, day, month) =>
        month ? `${day}/${month}/` : `${day}/`,
    );

    return deleting ? formatted.replace(/\/$/, '') : formatted;
}
export function parseDisplayDate(value: string): string | null {
    const match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value.trim());

    if (!match || Number(match[3]) < 1) {
        return null;
    }

    const iso = `${match[3]}-${match[2]}-${match[1]}`;
    const parsed = new Date(`${iso}T00:00:00Z`);

    return !Number.isNaN(parsed.getTime()) &&
        parsed.toISOString().slice(0, 10) === iso
        ? iso
        : null;
}
export const imageTypes = [
    'image/jpeg',
    'image/png',
    'image/webp',
    'image/gif',
    'image/bmp',
    'image/avif',
];

export function imageFileError(files: File[], limits: UploadLimits) {
    if (!files.length) {
        return 'Choose at least one photo.';
    }

    if (files.some((file) => !imageTypes.includes(file.type))) {
        return 'Please choose JPG, PNG, WebP, GIF, BMP or AVIF images.';
    }

    if (files.some((file) => file.size > limits.max_file_size_kb * 1024)) {
        return `Each photo must be smaller than ${limits.max_file_size_kb / 1024} MB.`;
    }

    return '';
}
export function existingImages(pin: PinDetails): DraftImage[] {
    return pin.images.map((image) => ({
        key: `image:${image.id}`,
        id: image.id,
        url: image.url,
    }));
}
export function pinFormData(
    title: string,
    date: string,
    tags: number[],
    images: DraftImage[],
    editing: boolean,
) {
    const form = new FormData();
    form.set('title', title.trim());
    form.set('date', date);
    tags.forEach((id, index) => form.append(`tags[${index}]`, String(id)));
    let fileIndex = 0;
    images.forEach((image, index) => {
        let key = String(image.id);

        if (image.file) {
            key = `new:${fileIndex}`;
            form.append(`images[${fileIndex++}]`, image.file);
        }

        if (editing) {
            form.append(`image_order[${index}]`, key);
        }
    });

    if (editing) {
        form.set('_method', 'PUT');
    }

    return form;
}

import type { Tag } from '@/types/gallery';

export async function galleryRequest<T = void>(
    url: string,
    options: RequestInit = {},
): Promise<T> {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN':
                document.querySelector<HTMLMetaElement>(
                    'meta[name="csrf-token"]',
                )?.content ?? '',
            ...(options.body && !(options.body instanceof FormData)
                ? { 'Content-Type': 'application/json' }
                : {}),
            ...options.headers,
        },
    });

    if (!response.ok) {
        const data = await response.json().catch(() => null);
        const validation = Object.values(data?.errors ?? {}).flat()[0];

        throw new Error(
            typeof validation === 'string'
                ? validation
                : 'Something went wrong. Please try again.',
        );
    }

    const body = await response.text();

    return body ? JSON.parse(body) : (undefined as T);
}

export function renameTag(id: number, title: string) {
    return galleryRequest<Tag>(`/tags/${id}`, {
        method: 'PUT',
        body: JSON.stringify({ title }),
    });
}

export function tagErrorMessage(reason: unknown) {
    if (!(reason instanceof Error)) {
        return 'Unable to save tag.';
    }

    return reason.message === 'validation.unique'
        ? 'A tag with this name already exists.'
        : reason.message;
}

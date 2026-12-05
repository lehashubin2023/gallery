import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { galleryRequest } from '@/lib/gallery-api';
import type { GalleryProps, ImagePage, SortDirection } from '@/types/gallery';

export function useGallery(props: GalleryProps) {
    const images = ref([...props.images]);
    const search = ref(props.search_query ?? '');
    const selectedTags = ref((props.selected_tags ?? []).map(Number));
    const sort = ref<SortDirection>(props.sort_by ?? 'desc');
    const last = ref(props.last);
    // The API exposes a cursor, but no has_more flag. An empty next page ends the list.
    const hasMore = ref(props.images.length > 0 && props.last !== null);
    const loading = ref(false);
    const pending = ref(false);
    const error = ref('');
    const busy = computed(() => loading.value || pending.value);
    let controller: AbortController | undefined;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let retryReset = false;

    function params() {
        const query = new URLSearchParams({
            search_query: search.value.trim(),
            sort_by: sort.value,
            last: '',
        });

        if (selectedTags.value.length) {
            selectedTags.value.forEach((id) =>
                query.append('tags[]', String(id)),
            );
        } else {
            query.set('tags', '');
        }

        return query;
    }

    async function load(reset = false) {
        if (!reset && (busy.value || !hasMore.value)) {
            return;
        }

        controller?.abort();
        const request = new AbortController();
        controller = request;
        loading.value = true;
        pending.value = false;
        error.value = '';
        retryReset = reset;
        const query = params();

        if (!reset && last.value !== null) {
            query.set('last', String(last.value));
        }

        try {
            const data = await galleryRequest<ImagePage>('/images?' + query, {
                signal: request.signal,
            });

            if (request.signal.aborted) {
                return;
            }

            const existing = new Set(
                reset ? [] : images.value.map((image) => image.id),
            );
            const incoming = data.images.filter(
                (image) => !existing.has(image.id),
            );
            images.value = reset ? incoming : [...images.value, ...incoming];
            hasMore.value =
                incoming.length > 0 &&
                data.last !== null &&
                (reset || data.last !== last.value);
            last.value = data.last;
        } catch (reason) {
            if (!request.signal.aborted) {
                error.value =
                    reason instanceof Error
                        ? reason.message
                        : 'Unable to load images.';
            }
        } finally {
            if (controller === request) {
                loading.value = false;
            }
        }
    }

    function scheduleReload(delay = 0) {
        clearTimeout(timer);
        controller?.abort();
        loading.value = false;
        pending.value = true;
        error.value = '';
        // Clear stale results so a new heading never describes the previous selection.
        images.value = [];
        last.value = null;
        timer = setTimeout(() => void load(true), delay);
    }

    watch(search, () => scheduleReload(350));
    watch([selectedTags, sort], () => scheduleReload());

    function toggleTag(id: number) {
        selectedTags.value = selectedTags.value.includes(id)
            ? selectedTags.value.filter((selected) => selected !== id)
            : [...selectedTags.value, id];
    }

    function showAll() {
        search.value = '';
        selectedTags.value = [];
    }

    onBeforeUnmount(() => {
        clearTimeout(timer);
        controller?.abort();
    });

    return {
        images,
        search,
        selectedTags,
        sort,
        hasMore,
        busy,
        error,
        load,
        toggleTag,
        showAll,
        retry: () => load(retryReset),
    };
}

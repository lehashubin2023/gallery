import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { galleryRequest } from '@/lib/gallery-api';
import type { GalleryProps, PinPage, SortDirection } from '@/types/gallery';

export function useGallery(props: GalleryProps) {
    const pins = ref([...props.pins]);
    const search = ref(props.filters.search_query ?? '');
    const selectedTags = ref((props.filters.tags ?? []).map(Number));
    const sort = ref<SortDirection>(props.filters.sort_by ?? 'desc');
    const last = ref(props.last);
    // The API exposes a cursor, but no has_more flag. An empty next page ends the list.
    const hasMore = ref(props.pins.length > 0 && props.last !== null);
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
            const data = await galleryRequest<PinPage>('/images?' + query, {
                signal: request.signal,
            });

            if (request.signal.aborted) {
                return;
            }

            const existing = new Set(
                reset ? [] : pins.value.map((pin) => pin.id),
            );
            const incoming = data.pins.filter((pin) => !existing.has(pin.id));
            pins.value = reset ? incoming : [...pins.value, ...incoming];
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
                        : 'Unable to load posts.';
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
        pins.value = [];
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

    function removePin(id: number) {
        pins.value = pins.value.filter((pin) => pin.id !== id);

        if (id === last.value) {
            last.value = pins.value.at(-1)?.id ?? null;
        }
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
        pins,
        search,
        selectedTags,
        sort,
        hasMore,
        busy,
        error,
        load,
        toggleTag,
        removePin,
        showAll,
        retry: () => load(retryReset),
    };
}

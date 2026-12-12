<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import ConfirmTagAction from '@/components/gallery/ConfirmTagAction.vue';
import GalleryIcon from '@/components/gallery/GalleryIcon.vue';
import GalleryScrollbar from '@/components/gallery/GalleryScrollbar.vue';
import GalleryTag from '@/components/gallery/GalleryTag.vue';
import ImageGrid from '@/components/gallery/ImageGrid.vue';
import PinViewer from '@/components/gallery/PinViewer.vue';
import UploadPins from '@/components/gallery/UploadPins.vue';
import { useGallery } from '@/composables/useGallery';
import { galleryRequest } from '@/lib/gallery-api';
import type {
    GalleryPin,
    GalleryProps,
    SortDirection,
    Tag,
} from '@/types/gallery';

const props = defineProps<GalleryProps>();
const {
    pins,
    search,
    selectedTags,
    sort,
    hasMore,
    busy,
    error,
    load,
    toggleTag,
    showAll,
    retry,
} = useGallery(props);
const tags = ref(props.tags.map((tag) => ({ ...tag })));
const expanded = ref(false);
const visibleTags = computed(() =>
    expanded.value ? tags.value : tags.value.slice(0, 16),
);
const sortOpen = ref(false);
const sortControl = ref<HTMLElement | null>(null);
const sortTrigger = ref<HTMLButtonElement | null>(null);
const searchInput = ref<HTMLInputElement | null>(null);
const activePin = ref<GalleryPin | null>(null);
const uploading = ref(false);
const tagList = ref<HTMLElement>();
let tagAnimation: Animation | undefined;
async function toggleExpanded() {
    const element = tagList.value;
    const before = element?.getBoundingClientRect().height;
    tagAnimation?.cancel();
    expanded.value = !expanded.value;
    await nextTick();

    if (
        !element ||
        before === undefined ||
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        return;
    }

    const after = element.getBoundingClientRect().height;
    tagAnimation = element.animate(
        [{ height: before + 'px' }, { height: after + 'px' }],
        { duration: 600, easing: 'ease-in-out' },
    );
}
function addTag(tag: Tag) {
    if (!tags.value.some((item) => item.id === tag.id)) {
        tags.value.push(tag);
    }
}
function updateTag(tag: Tag) {
    tags.value = tags.value.map((item) => (item.id === tag.id ? tag : item));
}
const sentinel = ref<HTMLElement | null>(null);
const nearEnd = ref(false);
const galleryContent = ref<HTMLElement>();
const floatingMoveUp = ref(false);
let contentObserver: ResizeObserver | undefined;
let scrollFrame = 0;
function updateMoveUp() {
    cancelAnimationFrame(scrollFrame);
    scrollFrame = requestAnimationFrame(() => {
        const rect = galleryContent.value
            ?.querySelector('.image-grid')
            ?.getBoundingClientRect();
        floatingMoveUp.value =
            !!rect && rect.top < 0 && rect.bottom > window.innerHeight;
    });
}
let pageObserver: IntersectionObserver | undefined;
type TagAction =
    | { action: 'rename'; tag: Tag; title: string }
    | { action: 'delete'; tag: Tag };
const pendingTagAction = ref<TagAction | null>(null);
const tagSaving = ref(false);
const tagError = ref('');
const selectedNames = computed(() =>
    tags.value
        .filter((tag) => selectedTags.value.includes(tag.id))
        .map((tag) => tag.title),
);
const heading = computed(() => {
    if (selectedNames.value.length) {
        return `Showing ${selectedNames.value.join(', ')}`;
    }

    if (search.value.trim()) {
        return `Looking for “${search.value.trim()}”`;
    }

    return 'Showing all I have in storage';
});
const unfiltered = computed(
    () => !selectedTags.value.length && !search.value.trim(),
);

async function openSort() {
    sortOpen.value = !sortOpen.value;

    if (sortOpen.value) {
        await nextTick();
        sortControl.value
            ?.querySelector<HTMLButtonElement>(
                `[data-direction="${sort.value}"]`,
            )
            ?.focus();
    }
}
function closeSort() {
    sortOpen.value = false;
    sortTrigger.value?.focus();
}
function chooseSort(direction: SortDirection) {
    sort.value = direction;
    closeSort();
}
function moveSortFocus(event: KeyboardEvent) {
    if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        event.preventDefault();
        const options = [
            ...(sortControl.value?.querySelectorAll<HTMLButtonElement>(
                '[role="menuitemradio"]',
            ) ?? []),
        ];
        const current = options.indexOf(
            document.activeElement as HTMLButtonElement,
        );
        const index =
            event.key === 'Home'
                ? 0
                : event.key === 'End'
                  ? options.length - 1
                  : (current +
                        (event.key === 'ArrowUp' ? -1 : 1) +
                        options.length) %
                    options.length;
        options[index]?.focus();
    }
}
function outsideSort(event: PointerEvent) {
    if (!sortControl.value?.contains(event.target as Node)) {
        sortOpen.value = false;
    }
}
function requestRename(tag: Tag, title: string) {
    pendingTagAction.value = { action: 'rename', tag, title };
    tagError.value = '';
}
function requestDelete(tag: Tag) {
    pendingTagAction.value = { action: 'delete', tag };
    tagError.value = '';
}
function closeTagAction() {
    const id = pendingTagAction.value?.tag.id;
    pendingTagAction.value = null;
    void nextTick(() => {
        const target =
            document.querySelector<HTMLButtonElement>(
                `[data-tag-id="${id}"]`,
            ) ??
            document.querySelector<HTMLButtonElement>('.tag-button') ??
            searchInput.value;
        target?.focus({ preventScroll: true });
    });
}
async function confirmTagAction() {
    if (!pendingTagAction.value || tagSaving.value) {
        return;
    }

    tagSaving.value = true;
    tagError.value = '';

    try {
        const operation = pendingTagAction.value;
        const { tag } = operation;

        if (operation.action === 'rename') {
            const saved = await galleryRequest<Tag>(`/tags/${tag.id}`, {
                method: 'PUT',
                body: JSON.stringify({ title: operation.title }),
            });
            tag.title = saved.title;
        } else {
            await galleryRequest(`/tags/${tag.id}`, { method: 'DELETE' });
            tags.value = tags.value.filter((item) => item.id !== tag.id);

            if (selectedTags.value.includes(tag.id)) {
                selectedTags.value = selectedTags.value.filter(
                    (id) => id !== tag.id,
                );
            }
        }

        closeTagAction();
    } catch (reason) {
        tagError.value =
            reason instanceof Error
                ? reason.message === 'validation.unique'
                    ? 'A tag with this name already exists.'
                    : reason.message
                : 'Unable to update tag.';
    } finally {
        tagSaving.value = false;
    }
}
function moveUp() {
    window.scrollTo({
        top: 0,
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches
            ? 'instant'
            : 'smooth',
    });
    searchInput.value?.focus({ preventScroll: true });
}
function loadAtEnd() {
    if (
        nearEnd.value &&
        !busy.value &&
        !error.value &&
        hasMore.value &&
        sentinel.value &&
        sentinel.value.getBoundingClientRect().top <= window.innerHeight + 320
    ) {
        void load();
    }
}
watch([busy, hasMore, nearEnd], () => void nextTick(loadAtEnd));
onMounted(() => {
    document.addEventListener('pointerdown', outsideSort);
    window.addEventListener('scroll', updateMoveUp, { passive: true });
    window.addEventListener('resize', updateMoveUp);
    contentObserver = new ResizeObserver(updateMoveUp);

    if (galleryContent.value) {
        contentObserver.observe(galleryContent.value);
    }

    updateMoveUp();
    pageObserver = new IntersectionObserver(
        ([entry]) => {
            nearEnd.value = entry.isIntersecting;
        },
        { rootMargin: '320px' },
    );

    if (sentinel.value) {
        pageObserver.observe(sentinel.value);
    }
});
onBeforeUnmount(() => {
    tagAnimation?.cancel();
    document.removeEventListener('pointerdown', outsideSort);
    pageObserver?.disconnect();
    contentObserver?.disconnect();
    cancelAnimationFrame(scrollFrame);
    window.removeEventListener('scroll', updateMoveUp);
    window.removeEventListener('resize', updateMoveUp);
});
</script>

<template>
    <Head title="Gallery" />
    <main class="gallery-page" lang="en">
        <header class="gallery-header">
            <form
                class="search-field"
                role="search"
                @submit.prevent="searchInput?.blur()"
            >
                <label for="gallery-search" class="visually-hidden"
                    >Search images</label
                >
                <input
                    id="gallery-search"
                    ref="searchInput"
                    v-model="search"
                    type="search"
                    placeholder="Looking for something?"
                    maxlength="255"
                    autocomplete="off"
                />
                <button
                    v-if="search"
                    type="button"
                    class="search-clear"
                    aria-label="Clear search"
                    @click="
                        search = '';
                        searchInput?.focus();
                    "
                >
                    <GalleryIcon name="clear" />
                </button>
            </form>
            <div class="filter-row">
                <div
                    ref="tagList"
                    id="gallery-tags"
                    class="tag-list"
                    aria-label="Filter by tags"
                >
                    <GalleryTag
                        v-for="tag in visibleTags"
                        :key="tag.id"
                        :tag="tag"
                        manageable
                        :removable="false"
                        actions-menu
                        :selected="selectedTags.includes(tag.id)"
                        :disabled="tagSaving"
                        @toggle="toggleTag(tag.id)"
                        @rename="requestRename(tag, $event)"
                        @delete="requestDelete(tag)"
                    />
                    <button
                        v-if="tags.length > 16"
                        type="button"
                        class="ui-pill more-button"
                        :aria-expanded="expanded"
                        aria-controls="gallery-tags"
                        @click="toggleExpanded"
                    >
                        {{
                            expanded ? 'Show less' : `+${tags.length - 16} more`
                        }}
                    </button>
                </div>
                <div
                    ref="sortControl"
                    class="sort-control"
                    @keydown.esc.prevent.stop="closeSort"
                    @focusout="
                        (event) => {
                            if (
                                !sortControl?.contains(
                                    event.relatedTarget as Node,
                                )
                            )
                                sortOpen = false;
                        }
                    "
                >
                    <button
                        ref="sortTrigger"
                        type="button"
                        class="ui-pill ui-icon sort-trigger"
                        :class="{ 'is-selected': sortOpen }"
                        aria-label="Sort images"
                        aria-haspopup="menu"
                        :aria-expanded="sortOpen"
                        aria-controls="sort-menu"
                        @click="openSort"
                        @keydown.down.prevent="!sortOpen && openSort"
                    >
                        <GalleryIcon name="sort" />
                    </button>
                    <div
                        v-if="sortOpen"
                        id="sort-menu"
                        class="sort-menu"
                        role="menu"
                        aria-label="Image order"
                        @keydown="moveSortFocus"
                    >
                        <button
                            type="button"
                            role="menuitemradio"
                            data-direction="desc"
                            :aria-checked="sort === 'desc'"
                            @click="chooseSort('desc')"
                        >
                            recent first
                        </button>
                        <button
                            type="button"
                            role="menuitemradio"
                            data-direction="asc"
                            :aria-checked="sort === 'asc'"
                            @click="chooseSort('asc')"
                        >
                            oldest first
                        </button>
                    </div>
                </div>
            </div>
            <button
                v-if="tags.length"
                type="button"
                class="ui-pill show-all"
                :class="{ 'is-selected': unfiltered }"
                :aria-pressed="unfiltered"
                @click="showAll"
            >
                Show all
            </button>
            <h1 class="gallery-heading" :title="heading" aria-live="polite">
                <template v-if="unfiltered"
                    >Showing all I have<br />in storage</template
                ><template v-else>{{ heading }}</template>
            </h1>
        </header>
        <section
            ref="galleryContent"
            id="gallery-content"
            class="gallery-content"
            aria-label="Images"
            :aria-busy="busy"
        >
            <div class="gallery-toolbar">
                <button
                    type="button"
                    class="ui-pill create-button"
                    @click="uploading = true"
                >
                    <span class="create-plus-slot"
                        ><img
                            class="create-plus"
                            src="/design-assets/figma/create-plus.svg"
                            alt=""
                            aria-hidden="true" /></span
                    >Create new
                </button>
            </div>
            <ImageGrid :pins="pins" @open="activePin = $event" />
            <div v-if="busy" class="gallery-state" role="status">
                <span class="loading-dot"></span>Loading images…
            </div>
            <div v-else-if="error" class="gallery-state">
                <p class="form-error" role="alert">{{ error }}</p>
                <button type="button" class="ui-pill" @click="retry">
                    Try again
                </button>
            </div>
            <div v-else-if="!pins.length" class="gallery-empty">
                <h2>
                    {{
                        unfiltered
                            ? 'A little room for inspiration.'
                            : 'Nothing here just yet.'
                    }}
                </h2>
                <p>
                    {{
                        unfiltered
                            ? 'Your images will appear here.'
                            : 'Try another search or a different tag.'
                    }}
                </p>
                <button
                    v-if="tags.length && !unfiltered"
                    type="button"
                    class="ui-pill"
                    @click="showAll"
                >
                    Show all
                </button>
            </div>
        </section>
        <GalleryScrollbar :content="galleryContent" />
        <div ref="sentinel" class="gallery-sentinel" aria-hidden="true"></div>
        <footer class="gallery-footer">
            <button
                v-if="hasMore && !error && pins.length"
                type="button"
                class="ui-pill load-more"
                :disabled="busy"
                @click="load()"
            >
                {{ busy ? 'Loading…' : 'Show more' }}
            </button>
            <h2 v-else-if="pins.length && !busy && !error">
                That’s all I’ve got.
            </h2>
            <button
                v-if="pins.length"
                type="button"
                class="ui-pill move-up"
                @click="moveUp"
            >
                <GalleryIcon name="up" />Move up
            </button>
        </footer>
        <button
            v-if="floatingMoveUp && pins.length"
            type="button"
            class="ui-pill move-up move-up--floating"
            @click="moveUp"
        >
            <GalleryIcon name="up" />Move up
        </button>
        <ConfirmTagAction
            v-if="pendingTagAction"
            :action="pendingTagAction.action"
            :tag-title="pendingTagAction.tag.title"
            :saving="tagSaving"
            :error="tagError"
            @cancel="closeTagAction"
            @confirm="confirmTagAction"
        />
        <UploadPins
            v-if="uploading"
            :tags="tags"
            :limits="upload_limits"
            @close="uploading = false"
            @saved="load(true)"
            @tag-created="addTag"
            @tag-updated="updateTag"
        />
        <PinViewer
            v-if="activePin"
            :key="activePin.id"
            :pin="activePin"
            :limits="upload_limits"
            @tag-created="addTag"
            @tag-updated="updateTag"
            @saved="load(true)"
            @close="activePin = null"
            @deleted="(id) => (pins = pins.filter((pin) => pin.id !== id))"
        />
    </main>
</template>

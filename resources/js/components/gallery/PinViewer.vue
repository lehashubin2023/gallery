<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { galleryRequest } from '@/lib/gallery-api';
import { displayDate, existingImages } from '@/lib/pin-editor';
import type {
    GalleryPin,
    PinDetails,
    PinResponse,
    Tag,
    UploadLimits,
} from '@/types/gallery';
import GalleryIcon from './GalleryIcon.vue';
import GalleryModal from './GalleryModal.vue';
import OriginalViewer from './OriginalViewer.vue';
import PinEditor from './PinEditor.vue';
import PinSlideshow from './PinSlideshow.vue';
const props = defineProps<{ pin: GalleryPin; limits: UploadLimits }>();
const emit = defineEmits<{
    close: [];
    deleted: [id: number];
    saved: [];
    tagCreated: [tag: Tag];
    tagUpdated: [tag: Tag];
}>();
const info = ref<PinDetails | null>(null);
const tags = ref<Tag[]>([]);
const slide = ref(0);
const loading = ref(true);
const error = ref('');
const editing = ref(false);
const fullscreen = ref(false);
const ownsFullscreen = ref(false);
function openOriginal() {
    if (!info.value?.images.length) {
        return;
    }

    ownsFullscreen.value =
        !document.fullscreenElement &&
        !!document.documentElement.requestFullscreen;

    if (ownsFullscreen.value) {
        void document.documentElement.requestFullscreen().catch(() => {
            ownsFullscreen.value = false;
        });
    }

    fullscreen.value = true;
}
function closeOriginal() {
    fullscreen.value = false;

    if (ownsFullscreen.value && document.fullscreenElement) {
        void document.exitFullscreen().catch(() => {});
    }

    ownsFullscreen.value = false;
}
const controller = new AbortController();
const images = computed(() =>
    info.value
        ? existingImages(info.value)
        : [{ key: String(props.pin.id), previewUrl: props.pin.minified_url }],
);
async function loadDetails() {
    error.value = '';
    loading.value = true;

    try {
        const data = await galleryRequest<PinResponse>(
            `/pins/${props.pin.id}`,
            { signal: controller.signal },
        );
        info.value = data.pin;
        tags.value = data.tags;
    } catch (reason) {
        if (!controller.signal.aborted) {
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Unable to open pin.';
        }
    } finally {
        loading.value = false;
    }
}
function saved() {
    editing.value = false;
    emit('saved');
    void loadDetails();
}
function removed() {
    emit('deleted', props.pin.id);
    emit('close');
}
function updateTag(tag: Tag) {
    tags.value = tags.value.map((item) => (item.id === tag.id ? tag : item));

    if (info.value) {
        info.value.tags = info.value.tags.map((item) =>
            item.id === tag.id ? tag : item,
        );
    }

    emit('tagUpdated', tag);
}
function keydown(event: KeyboardEvent) {
    if (editing.value || fullscreen.value || !info.value?.images.length) {
        return;
    }

    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        slide.value =
            (slide.value +
                (event.key === 'ArrowLeft' ? -1 : 1) +
                info.value.images.length) %
            info.value.images.length;
    }
}
onMounted(loadDetails);
onBeforeUnmount(() => {
    controller.abort();
    closeOriginal();
});
</script>
<template>
    <GalleryModal
        class="pin-viewer"
        label="View pin"
        @close="emit('close')"
        @keydown="keydown"
    >
        <button
            type="button"
            class="ui-pill ui-icon pin-view-back"
            aria-label="Close pin"
            autofocus
            @click="emit('close')"
        >
            <GalleryIcon name="left" />
        </button>
        <div class="pin-view-layout">
            <div class="pin-view-main">
                <PinSlideshow
                    v-model="slide"
                    :images="images"
                    :title="info?.title ?? ''"
                    fullscreen
                    @open="openOriginal"
                />
            </div>
            <aside class="pin-view-details">
                <div v-if="loading" class="pin-loading" role="status">
                    Loading…
                </div>
                <div v-if="error">
                    <p class="form-error" role="alert">{{ error }}</p>
                    <button class="ui-pill" type="button" @click="loadDetails">
                        Try again
                    </button>
                </div>
                <template v-if="info">
                    <h1>{{ info.title || 'Untitled' }}</h1>
                    <time :datetime="info.date">{{
                        displayDate(info.date)
                    }}</time>
                    <div class="pin-view-tags">
                        <span
                            v-for="tag in info.tags"
                            :key="tag.id"
                            class="ui-pill ui-pill--static"
                            >{{ tag.title }}</span
                        >
                    </div>
                </template>
            </aside>
        </div>
        <div class="pin-view-tools">
            <button
                type="button"
                class="ui-pill ui-icon"
                aria-label="Edit pin"
                :disabled="loading || !info"
                @click="editing = true"
            >
                <GalleryIcon name="edit" />
            </button>
            <button
                type="button"
                class="ui-pill ui-icon"
                aria-label="Open original photos"
                :disabled="loading || !info?.images.length"
                @click="openOriginal"
            >
                <GalleryIcon name="expand" />
            </button>
        </div>
        <OriginalViewer
            v-if="fullscreen && info"
            :images="info.images"
            :initial="slide"
            :title="info.title ?? ''"
            :native-fullscreen="ownsFullscreen"
            @close="closeOriginal"
        />
        <PinEditor
            v-if="editing && info"
            :pin="info"
            :tags="tags"
            :limits="limits"
            @close="editing = false"
            @saved="saved"
            @tag-updated="updateTag"
            @deleted="removed"
            @tag-created="
                tags.push($event);
                emit('tagCreated', $event);
            "
        />
    </GalleryModal>
</template>

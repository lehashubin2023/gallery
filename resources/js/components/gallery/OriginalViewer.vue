<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import type { PinImage } from '@/types/gallery';
import GalleryIcon from './GalleryIcon.vue';
import GalleryModal from './GalleryModal.vue';
import PinSlideshow from './PinSlideshow.vue';
const props = defineProps<{
    images: PinImage[];
    initial: number;
    title: string;
    nativeFullscreen: boolean;
}>();
const emit = defineEmits<{ close: [] }>();
const slide = ref(props.initial);
const visible = ref(false);
const showHint = ref(true);
let hintTimer: ReturnType<typeof setTimeout>;
const images = computed(() =>
    props.images.map((image) => ({
        key: String(image.id),
        previewUrl: image.url,
    })),
);
let timer: ReturnType<typeof setTimeout>;
function reveal() {
    visible.value = true;
    clearTimeout(timer);
    timer = setTimeout(() => {
        visible.value = false;
    }, 2200);
}
function keydown(event: KeyboardEvent) {
    reveal();

    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        slide.value =
            (slide.value +
                (event.key === 'ArrowLeft' ? -1 : 1) +
                props.images.length) %
            props.images.length;
    }
}
function fullscreenChanged() {
    if (props.nativeFullscreen && !document.fullscreenElement) {
        emit('close');
    }
}
onMounted(() => {
    hintTimer = setTimeout(() => {
        showHint.value = false;
    }, 2500);
    document.addEventListener('fullscreenchange', fullscreenChanged);
});
onBeforeUnmount(() => {
    clearTimeout(timer);
    clearTimeout(hintTimer);
    document.removeEventListener('fullscreenchange', fullscreenChanged);
});
</script>
<template>
    <GalleryModal
        class="original-viewer"
        :class="{ 'controls-visible': visible }"
        label="Original photos"
        @close="emit('close')"
        @pointermove="reveal"
        @pointerdown="reveal"
        @keydown="keydown"
    >
        <button
            class="ui-pill ui-icon original-close"
            type="button"
            aria-label="Close original photos"
            @click="emit('close')"
        >
            <GalleryIcon name="close" />
        </button>
        <PinSlideshow
            v-model="slide"
            autofocus
            :images="images"
            :title="title"
            fullscreen
        />
        <span v-if="showHint" class="original-hint" role="status"
            >press ESC to go back</span
        >
    </GalleryModal>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { viewerControlsAt } from '@/lib/slideshow-controls';
import type { PinImage } from '@/types/gallery';
import GalleryModal from './GalleryModal.vue';
import PinSlideshow from './PinSlideshow.vue';
const props = defineProps<{
    images: PinImage[];
    initial: number;
    title: string;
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
function pointerMoved(event: PointerEvent) {
    if (event.pointerType === 'touch') {
        return;
    }

    clearTimeout(hintTimer);
    const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
    const state = viewerControlsAt(event.clientY - rect.top, rect.height);
    visible.value = state.controls;
    showHint.value = state.hint;
}
function pointerDown(event: PointerEvent) {
    if (event.pointerType !== 'touch') {
        pointerMoved(event);

        return;
    }

    if (
        (event.target as HTMLElement).closest(
            '.slide-arrow, .slide-dots, .original-hint',
        )
    ) {
        return;
    }

    clearTimeout(hintTimer);
    visible.value = !visible.value;
    showHint.value = visible.value;
}
function hideControls() {
    clearTimeout(hintTimer);
    visible.value = false;
    showHint.value = false;
}
function keyboardControls(event: KeyboardEvent) {
    if (['Tab', 'ArrowLeft', 'ArrowRight'].includes(event.key)) {
        clearTimeout(hintTimer);
        visible.value = true;
        showHint.value = true;
    }
}
function keydown(event: KeyboardEvent) {
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        slide.value = Math.max(
            0,
            Math.min(
                slide.value + (event.key === 'ArrowLeft' ? -1 : 1),
                props.images.length - 1,
            ),
        );
    }
}
onMounted(() => {
    if (window.matchMedia('(hover: none)').matches) {
        visible.value = true;
    } else {
        hintTimer = setTimeout(() => {
            showHint.value = false;
        }, 2500);
    }
});
onBeforeUnmount(() => clearTimeout(hintTimer));
</script>
<template>
    <GalleryModal
        class="original-viewer"
        :class="{ 'controls-visible': visible, 'hint-visible': showHint }"
        label="Original photos"
        @close="emit('close')"
        @pointermove="pointerMoved"
        @pointerdown="pointerDown"
        @pointerleave="hideControls"
        @keydown.capture="keyboardControls"
        @keydown="keydown"
    >
        <PinSlideshow
            v-model="slide"
            autofocus
            :images="images"
            :title="title"
            :loop="false"
            fullscreen
        />
        <button
            type="button"
            class="original-hint"
            aria-label="Close original photos"
            @click="emit('close')"
        >
            press ESC to go back
        </button>
    </GalleryModal>
</template>

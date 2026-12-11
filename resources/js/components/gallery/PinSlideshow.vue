<script setup lang="ts">
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue';
import { slideshowDots } from '@/lib/slideshow-controls';
const props = withDefaults(
    defineProps<{
        images: { key: string; previewUrl: string }[];
        title?: string;
        fullscreen?: boolean;
        loop?: boolean;
        fit?: 'contain' | 'cover';
        openLabel?: string;
        loading?: 'eager' | 'lazy';
    }>(),
    {
        title: '',
        fullscreen: false,
        loop: true,
        fit: 'contain',
        openLabel: '',
        loading: 'eager',
    },
);
const slide = defineModel<number>({ default: 0 });
const emit = defineEmits<{ open: [index: number]; loaded: [ratio: number] }>();
const frame = ref<HTMLElement>();
const frameWidth = ref(0);
const frameHeight = ref(0);
const ratio = ref(1);
let observer: ResizeObserver | undefined;
const imageInset = computed(() =>
    props.fit === 'cover'
        ? 0
        : Math.max(0, (frameWidth.value - frameHeight.value * ratio.value) / 2),
);
function loaded(event: Event) {
    const image = event.target as HTMLImageElement;
    ratio.value = image.naturalWidth / (image.naturalHeight || 1);
    emit('loaded', ratio.value);
}
onMounted(() => {
    observer = new ResizeObserver(([entry]) => {
        frameWidth.value = entry.contentRect.width;
        frameHeight.value = entry.contentRect.height;
    });

    if (frame.value) {
        observer.observe(frame.value);
    }
});
onBeforeUnmount(() => observer?.disconnect());
const failed = ref(false);
const current = computed(() => props.images[slide.value]);
watch(
    () => props.images.length,
    (length) => {
        slide.value = Math.max(0, Math.min(slide.value, length - 1));
    },
);
watch(
    () => current.value?.previewUrl,
    () => {
        failed.value = false;
    },
);
const visibleDots = computed(() =>
    slideshowDots(props.images.length, slide.value).map((dot) => ({
        ...dot,
        key: props.images[dot.index].key,
    })),
);
const startX = ref(0);
function step(direction: number) {
    if (props.images.length > 1) {
        slide.value = props.loop
            ? (slide.value + direction + props.images.length) %
              props.images.length
            : Math.max(
                  0,
                  Math.min(slide.value + direction, props.images.length - 1),
              );
    }
}
function keydown(event: KeyboardEvent) {
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        event.stopPropagation();
        step(event.key === 'ArrowLeft' ? -1 : 1);
    }
}
function touchend(event: TouchEvent) {
    const distance = event.changedTouches[0].clientX - startX.value;

    if (Math.abs(distance) > 45) {
        step(distance < 0 ? 1 : -1);
    }
}
</script>
<template>
    <div
        ref="frame"
        class="pin-slideshow"
        :style="{ '--image-inset': `${imageInset}px` }"
        tabindex="0"
        role="region"
        aria-roledescription="carousel"
        aria-label="Pin photos"
        @keydown="keydown"
        @touchstart.passive="startX = $event.changedTouches[0].clientX"
        @touchend.passive="touchend"
    >
        <button
            v-if="current"
            type="button"
            class="slide-image-button"
            :aria-label="
                openLabel ||
                (fullscreen ? 'Open original image' : 'View all photos')
            "
            @click="emit('open', slide)"
        >
            <Transition name="slide-fade">
                <img
                    v-if="!failed"
                    :key="current.key"
                    :src="current.previewUrl"
                    :alt="title || `Photo ${slide + 1}`"
                    :style="{ objectFit: fit }"
                    :loading="loading"
                    decoding="async"
                    draggable="false"
                    @load="loaded"
                    @error="failed = true"
                />
                <span v-else class="image-fallback">Image unavailable</span>
            </Transition>
        </button>
        <template v-if="images.length > 1">
            <button
                v-if="loop || slide > 0"
                type="button"
                class="ui-pill ui-icon slide-arrow slide-arrow--previous"
                aria-label="Previous photo"
                @click="step(-1)"
            >
                <img
                    class="slide-arrow-art"
                    src="/design-assets/figma/slider-left.svg"
                    alt=""
                    aria-hidden="true"
                />
            </button>
            <button
                v-if="loop || slide < images.length - 1"
                type="button"
                class="ui-pill ui-icon slide-arrow slide-arrow--next"
                aria-label="Next photo"
                @click="step(1)"
            >
                <img
                    class="slide-arrow-art"
                    src="/design-assets/figma/slider-right.svg"
                    alt=""
                    aria-hidden="true"
                />
            </button>
            <div class="slide-dots" aria-label="Choose photo">
                <button
                    v-for="dot in visibleDots"
                    :key="dot.key"
                    type="button"
                    :class="{ 'is-current': slide === dot.index }"
                    :style="{ '--dot-size': `${dot.size}px` }"
                    :aria-label="`Photo ${dot.index + 1} of ${images.length}`"
                    :aria-current="slide === dot.index ? 'true' : undefined"
                    @click="slide = dot.index"
                >
                    <img
                        class="slide-dot-art"
                        :src="
                            slide === dot.index
                                ? '/design-assets/figma/dot-active.svg'
                                : dot.size === 8
                                  ? '/design-assets/figma/dot-small.svg'
                                  : dot.size === 11
                                    ? '/design-assets/figma/dot-medium.svg'
                                    : '/design-assets/figma/dot.svg'
                        "
                        alt=""
                        aria-hidden="true"
                    />
                </button>
            </div>
        </template>
        <span class="visually-hidden" aria-live="polite"
            >Photo {{ slide + 1 }} of {{ images.length }}</span
        >
    </div>
</template>

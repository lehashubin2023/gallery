<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { imageRatio, masonryLayout } from '@/lib/gallery-layout';
import type { GalleryPin } from '@/types/gallery';
import PinSlideshow from './PinSlideshow.vue';

const props = defineProps<{ pins: GalleryPin[] }>();
const emit = defineEmits<{
    open: [selection: { pin: GalleryPin; slide: number }];
}>();
const grid = ref<HTMLElement | null>(null);
const width = ref(0);
const columns = ref(4);
const gap = ref(20);
const ratios = reactive<Record<number, number>>({});
let observer: ResizeObserver | undefined;
const layout = computed(() =>
    masonryLayout(
        props.pins.map((pin) => imageRatio(ratios[pin.id] ?? 1, 1)),
        width.value,
        columns.value,
        gap.value,
    ),
);

const slides = reactive<Record<number, number>>({});
function loaded(pin: GalleryPin, ratio: number) {
    // Each displayed photo keeps its own proportions within the allowed bounds.
    ratios[pin.id] = ratio;
}
function fit(pin: GalleryPin): 'contain' | 'cover' {
    const ratio = ratios[pin.id] ?? 1;

    return imageRatio(ratio, 1) === ratio ? 'contain' : 'cover';
}
onMounted(() => {
    observer = new ResizeObserver(([entry]) => {
        width.value = entry.contentRect.width;
        const style = getComputedStyle(entry.target);
        columns.value =
            Number(style.getPropertyValue('--gallery-columns')) || 4;
        gap.value =
            Number.parseFloat(style.getPropertyValue('--gallery-gap')) || 20;
    });

    if (grid.value) {
        observer.observe(grid.value);
    }
});
onBeforeUnmount(() => observer?.disconnect());
</script>
<template>
    <div
        ref="grid"
        class="image-grid"
        :class="{ 'is-ready': width > 0 }"
        :style="width ? { height: `${layout.height}px` } : {}"
    >
        <div
            v-for="(pin, index) in pins"
            :key="pin.id"
            class="image-card"
            :style="
                width
                    ? {
                          width: `${layout.items[index].width}px`,
                          height: `${layout.items[index].height}px`,
                          transform: `translate(${layout.items[index].left}px, ${layout.items[index].top}px)`,
                      }
                    : {}
            "
        >
            <PinSlideshow
                v-model="slides[pin.id]"
                :images="pin.images"
                :open-label="`Open image ${pin.id}`"
                :fit="fit(pin)"
                :arrows="false"
                :loading="index < 12 ? 'eager' : 'lazy'"
                @loaded="loaded(pin, $event)"
                @open="emit('open', { pin, slide: $event })"
            />
        </div>
    </div>
</template>

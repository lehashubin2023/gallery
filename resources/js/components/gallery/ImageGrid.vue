<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { imageRatio, masonryLayout } from '@/lib/gallery-layout';
import type { GalleryImage } from '@/types/gallery';

const props = defineProps<{ images: GalleryImage[] }>();
const emit = defineEmits<{ open: [image: GalleryImage] }>();
const grid = ref<HTMLElement | null>(null);
const width = ref(0);
const columns = ref(4);
const gap = ref(20);
const ratios = reactive<Record<string, number>>({});
const failed = reactive<Record<string, boolean>>({});
let observer: ResizeObserver | undefined;
const layout = computed(() =>
    masonryLayout(
        props.images.map((image) => ratios[image.minified_url] ?? 1),
        width.value,
        columns.value,
        gap.value,
    ),
);

function loaded(image: GalleryImage, event: Event) {
    const target = event.target as HTMLImageElement;
    ratios[image.minified_url] = imageRatio(
        target.naturalWidth,
        target.naturalHeight,
    );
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
        <button
            v-for="(image, index) in images"
            :key="image.id"
            type="button"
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
            :aria-label="`Open image ${image.id}`"
            @click="emit('open', image)"
        >
            <img
                v-if="!failed[image.minified_url]"
                :src="image.minified_url"
                alt=""
                :loading="index < 12 ? 'eager' : 'lazy'"
                decoding="async"
                @load="loaded(image, $event)"
                @error="failed[image.minified_url] = true"
            />
            <span v-else class="image-fallback">Image unavailable</span>
        </button>
    </div>
</template>

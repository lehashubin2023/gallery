<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{ content?: HTMLElement }>();
const scrollbar = ref<HTMLElement>();
const top = ref(0);
const left = ref(0);
const height = ref(0);
const scrollRange = ref(0);
let observer: ResizeObserver | undefined;
let frame = 0;
let syncedScrollTop = 0;

function measure() {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(() => {
        scrollRange.value = Math.max(
            0,
            document.documentElement.scrollHeight - window.innerHeight,
        );
        const grid = props.content
            ?.querySelector('.image-grid')
            ?.getBoundingClientRect();
        top.value = Math.max(12, grid?.top ?? 0);
        left.value = Math.min(
            window.innerWidth - 14,
            (grid?.right ?? window.innerWidth) + 15,
        );
        const bottom = Math.min(window.innerHeight - 12, grid?.bottom ?? 0);
        height.value = Math.max(0, bottom - top.value);

        // The narrow native scroll area has the same range as the page.
        // Its own scrollbar keeps mouse dragging and keyboard scrolling native.
        void nextTick(() => {
            if (scrollbar.value && height.value >= 32) {
                scrollbar.value.scrollTop = window.scrollY;
                syncedScrollTop = scrollbar.value.scrollTop;
            }
        });
    });
}
function scrollPage() {
    if (
        scrollbar.value &&
        height.value >= 32 &&
        Math.abs(scrollbar.value.scrollTop - syncedScrollTop) > 1 &&
        Math.abs(scrollbar.value.scrollTop - window.scrollY) > 1
    ) {
        window.scrollTo({
            top: scrollbar.value.scrollTop,
            behavior: 'instant',
        });
    }
}
watch(
    () => props.content,
    (content, previous) => {
        if (previous) {
            observer?.unobserve(previous);
        }

        if (content) {
            observer?.observe(content);
        }

        measure();
    },
    { flush: 'post' },
);
onMounted(() => {
    observer = new ResizeObserver(measure);
    observer.observe(document.body);

    if (props.content) {
        observer.observe(props.content);
    }

    window.addEventListener('scroll', measure, { passive: true });
    window.addEventListener('resize', measure);
    measure();
});
onBeforeUnmount(() => {
    observer?.disconnect();
    cancelAnimationFrame(frame);
    window.removeEventListener('scroll', measure);
    window.removeEventListener('resize', measure);
});
</script>
<template>
    <div
        v-show="scrollRange > 0 && height >= 32"
        ref="scrollbar"
        class="gallery-scrollbar"
        role="region"
        aria-label="Scroll gallery"
        aria-controls="gallery-content"
        tabindex="0"
        :style="{ top: `${top}px`, left: `${left}px`, height: `${height}px` }"
        @scroll="scrollPage"
    >
        <div
            :style="{ width: '1px', height: `${height + scrollRange}px` }"
            aria-hidden="true"
        ></div>
    </div>
</template>

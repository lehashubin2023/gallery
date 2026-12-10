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
        const grid = props.content?.querySelector('.image-grid');
        const rect = grid?.getBoundingClientRect();
        scrollRange.value = Math.max(
            0,
            document.documentElement.scrollHeight - window.innerHeight,
        );
        top.value = Math.max(16, (rect?.top ?? 0) - 4);
        left.value = Math.min(window.innerWidth - 18, (rect?.right ?? 0) + 15);
        height.value = rect
            ? Math.max(
                  0,
                  Math.min(window.innerHeight - 16, rect.bottom) - top.value,
              )
            : 0;

        // The narrow native scroll area has the same range as the page.
        // Its own scrollbar keeps mouse dragging and keyboard scrolling native.
        void nextTick(() => {
            if (scrollbar.value) {
                scrollbar.value.scrollTop = window.scrollY;
                syncedScrollTop = scrollbar.value.scrollTop;
            }
        });
    });
}
function scrollPage() {
    if (
        scrollbar.value &&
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

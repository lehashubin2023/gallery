import { useResizeObserver } from '@vueuse/core';
import { nextTick, onMounted, ref, watch } from 'vue';
import type { Ref } from 'vue';
import type { Tag } from '@/types/gallery';

export function useTagLayout(tagIds: Ref<number[]>, availableTags: Ref<Tag[]>) {
    const tagList = ref<HTMLElement>();
    const tagsExpanded = ref(false);
    const hiddenTagIds = ref<number[]>([]);
    let tagWidth = 0;
    let measuringTags = false;
    async function measureTags() {
        if (measuringTags || !tagList.value) {
            return;
        }

        measuringTags = true;
        hiddenTagIds.value = [];
        await nextTick();
        const list = tagList.value;

        if (list && !tagsExpanded.value) {
            const nodes = [
                ...list.querySelectorAll<HTMLElement>('[data-editor-tag]'),
            ];
            const style = getComputedStyle(list);
            const width =
                list.clientWidth -
                parseFloat(style.paddingLeft) -
                parseFloat(style.paddingRight);
            const gap = parseFloat(style.columnGap);
            const moreButtonWidth = 144;
            let row = 1;
            let used = 0;
            let firstHidden: number | undefined;

            for (const [index, node] of nodes.entries()) {
                if (used && used + gap + node.offsetWidth > width) {
                    row++;
                    used = 0;
                }

                used += (used ? gap : 0) + node.offsetWidth;

                if (row === 3 && used + moreButtonWidth > width) {
                    firstHidden ??= index;
                }

                // Reserve room for the button only when a fourth row is needed.
                if (row > 3) {
                    hiddenTagIds.value = nodes
                        .slice(firstHidden ?? index)
                        .map((node) => Number(node.dataset.editorTag));
                    break;
                }
            }
        }

        measuringTags = false;
    }
    watch(
        [tagList, tagsExpanded, tagIds, availableTags],
        () => {
            void measureTags();
        },
        { deep: true, flush: 'post' },
    );

    onMounted(() => void document.fonts.ready.then(measureTags));
    useResizeObserver(tagList, ([entry]) => {
        if (entry.contentRect.width !== tagWidth) {
            tagWidth = entry.contentRect.width;
            void measureTags();
        }
    });

    return { tagList, tagsExpanded, hiddenTagIds };
}

<script setup lang="ts">
import { nextTick, ref } from 'vue';
import type { Tag } from '@/types/gallery';

const props = withDefaults(
    defineProps<{
        tag: Tag;
        selected: boolean;
        disabled?: boolean;
        manageable?: boolean;
        removable?: boolean;
        removeLabel?: string;
        toggleLabel?: string;
    }>(),
    { removable: true },
);
const emit = defineEmits<{ toggle: []; rename: [title: string]; delete: [] }>();
const editing = ref(false);
const draft = ref('');
const input = ref<HTMLInputElement | null>(null);

async function startEditing() {
    if (!props.manageable || props.disabled) {
        return;
    }

    draft.value = props.tag.title;
    editing.value = true;
    await nextTick();
    input.value?.focus();
    input.value?.select();
}
function onContextMenu(event: MouseEvent) {
    if (props.manageable) {
        event.preventDefault();
        void startEditing();
    }
}
function onKeydown(event: KeyboardEvent) {
    if (
        props.manageable &&
        (event.key === 'F2' || (event.shiftKey && event.key === 'F10'))
    ) {
        event.preventDefault();
        void startEditing();
    }
}
function finishEditing() {
    if (!editing.value) {
        return;
    }

    editing.value = false;
    const title = draft.value.trim();

    if (title && title !== props.tag.title) {
        emit('rename', title);
    }
}
</script>
<template>
    <span
        class="gallery-tag"
        :class="{
            'gallery-tag--manageable': manageable,
            'gallery-tag--removable': manageable && removable !== false,
        }"
    >
        <input
            v-if="editing"
            ref="input"
            v-model="draft"
            class="ui-pill tag-input"
            :style="{
                width: `${Math.min(32, Math.max(3, draft.length)) + 4}ch`,
            }"
            aria-label="Rename tag"
            maxlength="255"
            @keydown.enter.stop.prevent="finishEditing"
            @keydown.esc.stop.prevent="editing = false"
            @blur="finishEditing"
        />
        <template v-else>
            <button
                type="button"
                class="ui-pill tag-button"
                :class="{ 'is-selected': selected }"
                :aria-pressed="selected"
                :aria-label="toggleLabel"
                :data-tag-id="tag.id"
                :disabled="disabled"
                :title="
                    manageable
                        ? `${tag.title} · Right-click or press F2 to rename`
                        : tag.title
                "
                @click="emit('toggle')"
                @contextmenu="onContextMenu"
                @keydown="onKeydown"
            >
                <span class="tag-title">{{ tag.title }}</span>
            </button>
            <button
                v-if="manageable && removable !== false"
                type="button"
                class="tag-delete"
                :disabled="disabled"
                :aria-label="removeLabel ?? `Delete tag ${tag.title}`"
                :title="removeLabel ?? `Delete tag ${tag.title}`"
                @click.stop="emit('delete')"
            >
                <span class="tag-close-slot"
                    ><img
                        src="/design-assets/figma/tag-close.svg"
                        alt=""
                        aria-hidden="true"
                /></span>
            </button>
        </template>
    </span>
</template>

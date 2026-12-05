<script setup lang="ts">
import { nextTick, ref } from 'vue';
import type { Tag } from '@/types/gallery';

const props = defineProps<{
    tag: Tag;
    selected: boolean;
    disabled?: boolean;
}>();
const emit = defineEmits<{ toggle: []; rename: [title: string] }>();
const editing = ref(false);
const draft = ref('');
const input = ref<HTMLInputElement | null>(null);

async function startEditing() {
    if (props.disabled) {
        return;
    }

    draft.value = props.tag.title;
    editing.value = true;
    await nextTick();
    input.value?.focus();
    input.value?.select();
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
    <input
        v-if="editing"
        ref="input"
        v-model="draft"
        class="ui-pill tag-input"
        :style="{ width: `${Math.min(32, Math.max(3, draft.length)) + 4}ch` }"
        aria-label="Rename tag"
        @keydown.enter.prevent="finishEditing"
        @keydown.esc.prevent="editing = false"
        @blur="finishEditing"
    />
    <button
        v-else
        type="button"
        class="ui-pill tag-button"
        :class="{ 'is-selected': selected }"
        :aria-pressed="selected"
        :data-tag-id="tag.id"
        :disabled="disabled"
        :title="`${tag.title} · Right-click or press F2 to rename`"
        @click="emit('toggle')"
        @contextmenu.prevent="startEditing"
        @keydown.f2.prevent="startEditing"
        @keydown.shift.f10.prevent="startEditing"
    >
        {{ tag.title }}
    </button>
</template>

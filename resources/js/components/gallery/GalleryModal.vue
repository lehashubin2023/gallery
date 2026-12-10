<script setup lang="ts">
import { onMounted, ref } from 'vue';
const props = withDefaults(defineProps<{ label: string; busy?: boolean }>(), {
    busy: false,
});
const emit = defineEmits<{ close: [] }>();
const dialog = ref<HTMLDialogElement>();
onMounted(() => dialog.value?.showModal());
function backdrop(event: MouseEvent) {
    if (event.target !== dialog.value || props.busy || !dialog.value) {
        return;
    }

    const rect = dialog.value.getBoundingClientRect();

    if (
        event.clientX < rect.left ||
        event.clientX > rect.right ||
        event.clientY < rect.top ||
        event.clientY > rect.bottom
    ) {
        emit('close');
    }
}
</script>
<template>
    <dialog
        ref="dialog"
        class="ui-dialog"
        :aria-label="label"
        :aria-busy="busy"
        @cancel.prevent="!busy && emit('close')"
        @click="backdrop"
    >
        <slot />
    </dialog>
</template>

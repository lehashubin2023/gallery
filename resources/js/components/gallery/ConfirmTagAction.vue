<script setup lang="ts">
import { onMounted, ref } from 'vue';
import GalleryIcon from './GalleryIcon.vue';

const props = defineProps<{
    action: 'rename' | 'delete';
    tagTitle: string;
    saving: boolean;
    error: string;
}>();
const emit = defineEmits<{ cancel: []; confirm: [] }>();
const dialog = ref<HTMLDialogElement | null>(null);
onMounted(() => dialog.value?.showModal());

function onBackdropClick(event: MouseEvent) {
    if (props.saving || event.target !== dialog.value || !dialog.value) {
        return;
    }

    const bounds = dialog.value.getBoundingClientRect();

    if (
        event.clientX < bounds.left ||
        event.clientX > bounds.right ||
        event.clientY < bounds.top ||
        event.clientY > bounds.bottom
    ) {
        emit('cancel');
    }
}
</script>
<template>
    <dialog
        ref="dialog"
        class="ui-dialog confirm-dialog"
        :class="{ 'confirm-dialog--delete': action === 'delete' }"
        aria-labelledby="tag-confirm-title"
        :aria-describedby="
            action === 'delete' ? 'tag-delete-description' : undefined
        "
        :aria-busy="saving"
        @cancel.prevent="!saving && emit('cancel')"
        @click="onBackdropClick"
    >
        <button
            class="ui-pill ui-icon dialog-close"
            type="button"
            :aria-label="
                action === 'delete' ? 'Cancel deleting tag' : 'Cancel renaming'
            "
            :disabled="saving"
            @click="emit('cancel')"
        >
            <GalleryIcon name="close" />
        </button>
        <h2 id="tag-confirm-title">
            <template v-if="action === 'rename'"
                >Want to save<br />your changes?</template
            >
            <template v-else>Delete this tag?</template>
        </h2>
        <div v-if="action === 'delete'" id="tag-delete-description">
            <p class="confirm-tag-name">“{{ tagTitle }}”</p>
            <p class="confirm-tag-note">
                The tag will be removed from all images.
            </p>
        </div>
        <p v-if="error" class="form-error" role="alert">{{ error }}</p>
        <div class="dialog-actions">
            <button
                type="button"
                class="ui-pill"
                :disabled="saving"
                autofocus
                @click="emit('cancel')"
            >
                cancel
            </button>
            <button
                type="button"
                class="ui-pill ui-pill--dark"
                :disabled="saving"
                @click="emit('confirm')"
            >
                {{
                    action === 'delete'
                        ? saving
                            ? 'deleting…'
                            : 'delete'
                        : saving
                          ? 'saving…'
                          : 'save'
                }}
            </button>
        </div>
    </dialog>
</template>

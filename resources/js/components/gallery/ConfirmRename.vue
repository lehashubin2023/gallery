<script setup lang="ts">
import { onMounted, ref } from 'vue';
import GalleryIcon from './GalleryIcon.vue';

defineProps<{ saving: boolean; error: string }>();
const emit = defineEmits<{ cancel: []; save: [] }>();
const dialog = ref<HTMLDialogElement | null>(null);
onMounted(() => dialog.value?.showModal());
</script>
<template>
    <dialog
        ref="dialog"
        class="ui-dialog confirm-dialog"
        aria-labelledby="confirm-title"
        :aria-busy="saving"
        @cancel.prevent="!saving && emit('cancel')"
        @click="(event) => event.target === dialog && !saving && emit('cancel')"
    >
        <button
            class="ui-pill ui-icon dialog-close"
            type="button"
            aria-label="Cancel renaming"
            :disabled="saving"
            @click="emit('cancel')"
        >
            <GalleryIcon name="close" />
        </button>
        <h2 id="confirm-title">Want to save<br />your changes?</h2>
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
                @click="emit('save')"
            >
                {{ saving ? 'saving…' : 'save' }}
            </button>
        </div>
    </dialog>
</template>

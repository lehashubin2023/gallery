<script setup lang="ts">
import GalleryIcon from './GalleryIcon.vue';
import GalleryModal from './GalleryModal.vue';
withDefaults(
    defineProps<{
        title: string;
        confirmLabel?: string;
        cancelLabel?: string;
        busy?: boolean;
        error?: string;
        closeLabel?: string;
    }>(),
    {
        confirmLabel: 'save',
        cancelLabel: 'cancel',
        busy: false,
        error: '',
        closeLabel: 'Close confirmation',
    },
);
const emit = defineEmits<{ confirm: []; cancel: []; dismiss: [] }>();
</script>
<template>
    <GalleryModal
        class="confirm-dialog"
        :class="{ 'confirm-dialog--delete': confirmLabel === 'delete' }"
        :label="title"
        :busy="busy"
        @close="emit('dismiss')"
    >
        <button
            type="button"
            class="ui-pill ui-icon dialog-close"
            :aria-label="closeLabel"
            :disabled="busy"
            @click="emit('dismiss')"
        >
            <GalleryIcon name="close" />
        </button>
        <h2>
            <template v-if="title === 'Want to save your changes?'"
                >Want to save<br />your changes?</template
            ><template v-else>{{ title }}</template>
        </h2>
        <slot />
        <p v-if="error" class="form-error" role="alert">{{ error }}</p>
        <div class="dialog-actions">
            <button
                type="button"
                class="ui-pill"
                :disabled="busy"
                autofocus
                @click="emit('cancel')"
            >
                {{ cancelLabel }}
            </button>
            <button
                type="button"
                class="ui-pill ui-pill--dark"
                :disabled="busy"
                @click="emit('confirm')"
            >
                {{ busy ? 'please wait…' : confirmLabel }}
            </button>
        </div>
    </GalleryModal>
</template>

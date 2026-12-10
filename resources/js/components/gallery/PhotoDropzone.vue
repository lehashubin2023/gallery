<script setup lang="ts">
import { ref } from 'vue';
import { imageFileError } from '@/lib/pin-editor';
import type { UploadLimits } from '@/types/gallery';
const props = defineProps<{ limits: UploadLimits }>();
const emit = defineEmits<{ files: [files: File[]] }>();
const input = ref<HTMLInputElement>();
const dragDepth = ref(0);
const error = ref('');
function select(files: File[]) {
    error.value = imageFileError(files, props.limits);

    if (!error.value) {
        emit('files', files);
    }
}
function change(event: Event) {
    const target = event.target as HTMLInputElement;
    select(Array.from(target.files ?? []));
    target.value = '';
}
function drop(event: DragEvent) {
    dragDepth.value = 0;
    select(Array.from(event.dataTransfer?.files ?? []));
}
</script>
<template>
    <div
        class="photo-dropzone"
        :class="{ 'is-dragging': dragDepth > 0 }"
        @dragenter.prevent="dragDepth++"
        @dragleave.prevent="dragDepth = Math.max(0, dragDepth - 1)"
        @dragover.prevent
        @drop.prevent="drop"
    >
        <div class="dropzone-prompt">
            <h2>Drag and drop here</h2>
            <p>
                or
                <button type="button" class="ui-pill" @click="input?.click()">
                    browse
                </button>
            </p>
            <input
                ref="input"
                class="visually-hidden"
                tabindex="-1"
                type="file"
                accept="image/jpeg,image/png,image/webp,image/gif,image/bmp,image/avif"
                multiple
                aria-label="Choose photos"
                @change="change"
            />
            <p v-if="error" class="form-error" role="alert">{{ error }}</p>
        </div>
    </div>
</template>

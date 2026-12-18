<script setup lang="ts">
import { computed, ref } from 'vue';
import type { Tag, UploadLimits } from '@/types/gallery';
import ConfirmAction from './ConfirmAction.vue';
import GalleryIcon from './GalleryIcon.vue';
import GalleryModal from './GalleryModal.vue';
import PhotoDropzone from './PhotoDropzone.vue';
import PinEditor from './PinEditor.vue';
const props = defineProps<{
    tags: Tag[];
    limits: UploadLimits;
    initialTagId?: number;
}>();
const emit = defineEmits<{
    close: [];
    saved: [lastTagId?: number];
    tagCreated: [tag: Tag];
    tagUpdated: [tag: Tag];
}>();
const selected = ref<File[]>([]);
const decision = ref<'combine' | 'limit' | null>(null);
const drafts = ref<File[][]>([]);
const index = ref(0);
const trim = ref(false);
const current = computed(() => drafts.value[index.value]);
function choose(files: File[]) {
    selected.value = files;

    if (files.length === 1) {
        begin(true);
    } else {
        decision.value =
            files.length > props.limits.max_images ? 'limit' : 'combine';
    }
}
function begin(combine: boolean) {
    drafts.value = combine
        ? [selected.value]
        : selected.value.map((file) => [file]);
    trim.value = combine && selected.value.length > props.limits.max_images;
    index.value = 0;
    decision.value = null;
}
function advance(saved: boolean, lastTagId?: number) {
    if (saved) {
        emit('saved', lastTagId);
    }

    index.value++;
    trim.value = false;

    if (index.value >= drafts.value.length) {
        emit('close');
    }
}
</script>
<template>
    <PinEditor
        v-if="current"
        :key="index"
        :files="current"
        :initial-tag-id="initialTagId"
        :tags="tags"
        :limits="limits"
        :start-with-photos="trim"
        :progress="
            drafts.length > 1 ? `Post ${index + 1} of ${drafts.length}` : ''
        "
        @close="emit('close')"
        @saved="advance(true, $event)"
        @discarded="advance(false)"
        @tag-created="emit('tagCreated', $event)"
        @tag-updated="emit('tagUpdated', $event)"
    />
    <GalleryModal
        v-else
        class="pin-editor upload-dialog"
        label="Upload photos"
        @close="emit('close')"
    >
        <button
            type="button"
            class="ui-pill ui-icon panel-back"
            aria-label="Close upload"
            @click="emit('close')"
        >
            <GalleryIcon name="left" />
        </button>
        <PhotoDropzone :limits="limits" @files="choose" />
        <ConfirmAction
            class="pin-confirm"
            v-if="decision"
            :title="
                decision === 'limit'
                    ? `You can’t group more than ${limits.max_images} photos`
                    : 'Combine photos as a group?'
            "
            :cancel-label="
                decision === 'limit' ? `save as ${selected.length} posts` : 'no'
            "
            :confirm-label="decision === 'limit' ? 'go to delete' : 'combine'"
            @dismiss="decision = null"
            @cancel="begin(false)"
            @confirm="begin(true)"
        />
    </GalleryModal>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import type { DraftImage, UploadLimits } from '@/types/gallery';
import ConfirmAction from './ConfirmAction.vue';
import GalleryIcon from './GalleryIcon.vue';
import PhotoDropzone from './PhotoDropzone.vue';
const props = defineProps<{
    images: DraftImage[];
    limits: UploadLimits;
    makeImages: (files: File[]) => DraftImage[];
}>();
const emit = defineEmits<{
    close: [];
    apply: [images: DraftImage[]];
    deletePin: [];
}>();
const items = ref([...props.images]);
const adding = ref(false);
const reordering = ref(false);
const dragged = ref<string | null>(null);
const grabbed = ref<string | null>(null);
const confirm = ref<'save' | 'leave' | null>(null);
const changed = computed(
    () =>
        items.value.map((image) => image.key).join(',') !==
        props.images.map((image) => image.key).join(','),
);
const valid = computed(
    () =>
        items.value.length > 0 && items.value.length <= props.limits.max_images,
);
function removePhoto(index: number) {
    if (items.value.length === 1) {
        emit('deletePin');

        return;
    }

    items.value.splice(index, 1);
}
function move(key: string, index: number) {
    const from = items.value.findIndex((image) => image.key === key);

    if (
        from < 0 ||
        from === index ||
        index < 0 ||
        index >= items.value.length
    ) {
        return;
    }

    const result = [...items.value];
    const [image] = result.splice(from, 1);
    result.splice(index, 0, image);
    items.value = result;
}
function startDrag(event: DragEvent, key: string) {
    if (!reordering.value) {
        event.preventDefault();

        return;
    }

    dragged.value = key;

    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', key);
        const tile = event.currentTarget as HTMLElement;
        // The native drag preview is captured before Vue updates the DOM.
        tile.classList.add('is-dragging');
        event.dataTransfer.setDragImage(
            tile,
            tile.clientWidth / 2,
            tile.clientHeight / 2,
        );
    }
}
function drop(index: number) {
    if (dragged.value) {
        move(dragged.value, index);
    }

    releaseGrab();
}
function releaseGrab(event?: PointerEvent) {
    grabbed.value = null;

    // A native mouse drag fires pointercancel before dragend/drop.
    if (!event || event.pointerType !== 'mouse') {
        dragged.value = null;
    }
}
function cancelDrag() {
    releaseGrab();
}
function pointerStart(event: PointerEvent, key: string) {
    if (!reordering.value || event.button !== 0 || !event.isPrimary) {
        return;
    }

    grabbed.value = key;

    if (event.pointerType !== 'mouse') {
        dragged.value = key;
        (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
    }
}
function pointerMove(event: PointerEvent) {
    if (!dragged.value || event.pointerType === 'mouse') {
        return;
    }

    const key = document
        .elementFromPoint(event.clientX, event.clientY)
        ?.closest<HTMLElement>('[data-photo-key]')?.dataset.photoKey;

    if (key) {
        move(
            dragged.value,
            items.value.findIndex((item) => item.key === key),
        );
    }
}
function goBack() {
    if (adding.value) {
        adding.value = false;
    } else if (changed.value) {
        confirm.value = 'leave';
    } else {
        emit('close');
    }
}
function add(files: File[]) {
    items.value = [...items.value, ...props.makeImages(files)];
    adding.value = false;
}
onMounted(() => {
    window.addEventListener('pointerup', releaseGrab);
    window.addEventListener('pointercancel', releaseGrab);
    window.addEventListener('blur', cancelDrag);
});
onBeforeUnmount(() => {
    window.removeEventListener('pointerup', releaseGrab);
    window.removeEventListener('pointercancel', releaseGrab);
    window.removeEventListener('blur', cancelDrag);
});
defineExpose({ goBack });
</script>
<template>
    <div class="pin-photos-panel">
        <button
            type="button"
            class="ui-pill ui-icon panel-back"
            aria-label="Back to pin editor"
            @click="goBack"
        >
            <GalleryIcon name="left" />
        </button>
        <PhotoDropzone v-if="adding" :limits="limits" @files="add" />
        <template v-else>
            <TransitionGroup
                tag="div"
                name="photo-tile"
                class="pin-photo-grid"
                :class="{ 'is-reordering': reordering }"
                role="list"
                aria-label="Photos in display order"
            >
                <div
                    v-for="(image, index) in items"
                    :key="image.key"
                    class="pin-photo-tile"
                    :class="{
                        'is-dragging':
                            dragged === image.key || grabbed === image.key,
                    }"
                    :data-photo-key="image.key"
                    :draggable="reordering"
                    :tabindex="reordering ? 0 : undefined"
                    role="listitem"
                    :aria-label="`Photo ${index + 1}${index === 0 ? ', cover' : ''}`"
                    @dragstart="startDrag($event, image.key)"
                    @dragend="cancelDrag"
                    @dragover.prevent
                    @drop.prevent="drop(index)"
                    @pointerdown="pointerStart($event, image.key)"
                    @pointermove="pointerMove"
                    @keydown.esc.stop="cancelDrag"
                    @keydown.left.prevent="
                        reordering && move(image.key, index - 1)
                    "
                    @keydown.right.prevent="
                        reordering && move(image.key, index + 1)
                    "
                >
                    <img
                        :src="image.url"
                        :alt="`Photo ${index + 1}`"
                        draggable="false"
                    />
                    <div v-if="!reordering" class="photo-tile-actions">
                        <button
                            type="button"
                            class="ui-pill ui-pill--overlay"
                            :disabled="index === 0"
                            @click="move(image.key, 0)"
                        >
                            {{ index === 0 ? 'main photo' : 'set as main' }}
                        </button>
                        <button
                            type="button"
                            class="ui-pill ui-pill--overlay"
                            @click="removePhoto(index)"
                        >
                            delete
                        </button>
                    </div>
                    <template v-else>
                        <span
                            class="ui-pill ui-icon ui-pill--static photo-move-indicator"
                            aria-hidden="true"
                        >
                            <GalleryIcon name="move" />
                        </span>
                        <button
                            type="button"
                            class="ui-pill ui-icon ui-pill--overlay photo-remove"
                            :aria-label="`Delete photo ${index + 1}`"
                            @pointerdown.stop
                            @dragstart.stop.prevent
                            @click="removePhoto(index)"
                        >
                            <GalleryIcon name="close" />
                        </button>
                    </template>
                </div>
            </TransitionGroup>
            <p
                v-if="items.length > limits.max_images"
                class="form-error photo-limit-message"
                role="alert"
            >
                You can’t group more than {{ limits.max_images }} photos. Remove
                {{ items.length - limits.max_images }} to continue.
            </p>
            <div class="panel-footer" :class="{ 'is-reordering': reordering }">
                <div v-if="!reordering" class="panel-footer-start">
                    <button
                        type="button"
                        class="ui-pill"
                        :disabled="items.length < 2"
                        @click="reordering = true"
                    >
                        reorder
                    </button>
                    <button
                        type="button"
                        class="ui-pill"
                        :disabled="items.length >= limits.max_images"
                        @click="adding = true"
                    >
                        add
                    </button>
                </div>
                <button
                    type="button"
                    class="ui-pill ui-pill--dark"
                    :disabled="!valid || !changed"
                    @click="confirm = 'save'"
                >
                    save
                </button>
            </div>
            <p class="visually-hidden" aria-live="polite">
                {{ items.length }} photos.
                {{
                    reordering
                        ? 'Drag to reorder, or focus a photo and use the left and right arrow keys.'
                        : ''
                }}
            </p>
        </template>
        <ConfirmAction
            class="pin-confirm"
            v-if="confirm"
            :title="
                confirm === 'leave'
                    ? 'Go back? Your changes won’t be saved.'
                    : 'Want to save your changes?'
            "
            :cancel-label="confirm === 'leave' ? 'go back' : 'cancel'"
            @dismiss="confirm = null"
            @cancel="confirm === 'leave' ? emit('close') : (confirm = null)"
            @confirm="valid ? emit('apply', items) : (confirm = null)"
        >
            <p v-if="!valid" class="form-error">
                Keep between 1 and {{ limits.max_images }} photos before saving.
            </p>
        </ConfirmAction>
    </div>
</template>

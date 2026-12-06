<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { galleryRequest } from '@/lib/gallery-api';
import type { GalleryPin, PinDetails, PinResponse, Tag } from '@/types/gallery';
import GalleryIcon from './GalleryIcon.vue';

const props = defineProps<{ pin: GalleryPin }>();
const emit = defineEmits<{ close: []; deleted: [id: number]; saved: [] }>();
const dialog = ref<HTMLDialogElement | null>(null);
const info = ref<PinDetails | null>(null);
const list = computed(() => info.value?.images ?? []);
const tags = ref<Tag[]>([]);
const slide = ref(0);
const loading = ref(true);
const saving = ref(false);
const error = ref('');
const editing = ref(false);
const confirmingDelete = ref(false);
const title = ref('');
const date = ref('');
const tagIds = ref<number[]>([]);
const request = new AbortController();
const currentUrl = computed(
    () => list.value[slide.value]?.minified_url ?? props.pin.minified_url,
);

onMounted(async () => {
    dialog.value?.showModal();

    try {
        const data = await galleryRequest<PinResponse>(
            `/pins/${props.pin.id}`,
            {
                signal: request.signal,
            },
        );
        info.value = data.pin;
        tags.value = data.tags;
    } catch (reason) {
        if (!request.signal.aborted) {
            error.value =
                reason instanceof Error
                    ? reason.message
                    : 'Unable to open image.';
        }
    } finally {
        loading.value = false;
    }
});
onBeforeUnmount(() => request.abort());

const canEdit = computed(
    () => info.value && 'title' in info.value && Array.isArray(info.value.tags),
);
function startEdit() {
    if (!canEdit.value) {
        return;
    }

    title.value = info.value?.title ?? '';
    date.value = info.value?.date ?? '';
    tagIds.value = info.value?.tags?.map((tag) => tag.id) ?? [];
    editing.value = true;
}
async function save() {
    saving.value = true;
    error.value = '';

    try {
        await galleryRequest(`/pins/${props.pin.id}`, {
            method: 'PUT',
            body: JSON.stringify({
                title: title.value,
                date: date.value,
                tags: tagIds.value,
            }),
        });

        if (info.value) {
            info.value.title = title.value;
            info.value.date = date.value;
            info.value.tags = tags.value.filter((tag) =>
                tagIds.value.includes(tag.id),
            );
        }

        editing.value = false;
        emit('saved');
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Unable to save pin.';
    } finally {
        saving.value = false;
    }
}
async function remove() {
    saving.value = true;
    error.value = '';

    try {
        await galleryRequest(`/pins/${props.pin.id}`, { method: 'DELETE' });
        emit('deleted', props.pin.id);
        emit('close');
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Unable to delete pin.';
    } finally {
        saving.value = false;
    }
}
function onBackdropClick(event: MouseEvent) {
    if (saving.value || event.target !== dialog.value || !dialog.value) {
        return;
    }

    const bounds = dialog.value.getBoundingClientRect();

    if (
        event.clientX < bounds.left ||
        event.clientX > bounds.right ||
        event.clientY < bounds.top ||
        event.clientY > bounds.bottom
    ) {
        emit('close');
    }
}
function step(direction: number) {
    if (!editing.value && list.value.length > 1) {
        slide.value =
            (slide.value + direction + list.value.length) % list.value.length;
    }
}
</script>
<template>
    <dialog
        ref="dialog"
        class="ui-dialog image-dialog"
        aria-label="Image preview"
        @cancel.prevent="!saving && emit('close')"
        @click="onBackdropClick"
        @keydown.left="step(-1)"
        @keydown.right="step(1)"
    >
        <button
            type="button"
            class="ui-pill ui-icon dialog-close"
            aria-label="Close preview"
            :disabled="saving"
            autofocus
            @click="emit('close')"
        >
            <GalleryIcon name="close" />
        </button>
        <img
            class="preview-image"
            :src="currentUrl"
            :alt="info?.title || 'Image preview'"
        />
        <div v-if="list.length > 1" class="preview-navigation">
            <button
                type="button"
                class="ui-pill ui-icon"
                aria-label="Previous image"
                @click="step(-1)"
            >
                <GalleryIcon name="left" />
            </button>
            <span>{{ slide + 1 }} / {{ list.length }}</span>
            <button
                type="button"
                class="ui-pill ui-icon"
                aria-label="Next image"
                @click="step(1)"
            >
                <GalleryIcon name="right" />
            </button>
        </div>
        <p v-if="loading" class="preview-status" role="status">Loading…</p>
        <p v-if="error" class="form-error" role="alert">{{ error }}</p>
        <template v-if="info">
            <form v-if="editing" class="preview-form" @submit.prevent="save">
                <label for="pin-title">Title</label>
                <textarea
                    id="pin-title"
                    v-model="title"
                    rows="3"
                    maxlength="5000"
                    :disabled="saving"
                ></textarea>
                <label for="pin-date">Date</label>
                <input
                    id="pin-date"
                    v-model="date"
                    type="date"
                    required
                    :disabled="saving"
                />
                <fieldset :disabled="saving">
                    <legend>Tags</legend>
                    <label
                        v-for="tag in tags"
                        :key="tag.id"
                        class="preview-tag-option"
                        ><input
                            v-model="tagIds"
                            type="checkbox"
                            :value="tag.id"
                        />
                        {{ tag.title }}</label
                    >
                </fieldset>
                <div class="dialog-actions">
                    <button
                        type="button"
                        class="ui-pill"
                        :disabled="saving"
                        @click="editing = false"
                    >
                        cancel</button
                    ><button
                        type="submit"
                        class="ui-pill ui-pill--dark"
                        :disabled="saving"
                    >
                        {{ saving ? 'saving…' : 'save' }}
                    </button>
                </div>
            </form>
            <template v-else>
                <p v-if="info.title" class="preview-description">
                    {{ info.title }}
                </p>
                <p class="preview-date">
                    <time :datetime="info.date">{{ info.date }}</time>
                </p>
                <div class="preview-tags">
                    <span v-for="tag in info.tags" :key="tag.id"
                        >#{{
                            tags.find((item) => item.id === tag.id)?.title ??
                            tag.title
                        }}</span
                    >
                </div>
                <div v-if="confirmingDelete" class="preview-delete">
                    <p>
                        Delete this pin{{
                            list.length > 1 ? ' and all its images' : ''
                        }}?
                    </p>
                    <div class="dialog-actions">
                        <button
                            type="button"
                            class="ui-pill"
                            :disabled="saving"
                            @click="confirmingDelete = false"
                        >
                            cancel</button
                        ><button
                            type="button"
                            class="ui-pill ui-pill--dark"
                            :disabled="saving"
                            @click="remove"
                        >
                            {{ saving ? 'deleting…' : 'delete' }}
                        </button>
                    </div>
                </div>
                <div v-else class="dialog-actions">
                    <button
                        type="button"
                        class="ui-pill"
                        v-if="canEdit"
                        @click="startEdit"
                    >
                        <GalleryIcon name="edit" />Edit</button
                    ><button
                        type="button"
                        class="text-button"
                        @click="confirmingDelete = true"
                    >
                        Delete
                    </button>
                </div>
            </template>
        </template>
    </dialog>
</template>

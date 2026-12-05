<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { galleryRequest } from '@/lib/gallery-api';
import type { GalleryImage, ImageDetails, Tag } from '@/types/gallery';
import GalleryIcon from './GalleryIcon.vue';

const props = defineProps<{ image: GalleryImage; tags: Tag[] }>();
const emit = defineEmits<{ close: []; deleted: [id: number] }>();
const dialog = ref<HTMLDialogElement | null>(null);
const info = ref<ImageDetails | null>(null);
const list = ref<ImageDetails[]>([]);
const slide = ref(0);
const loading = ref(true);
const saving = ref(false);
const error = ref('');
const editing = ref(false);
const confirmingDelete = ref(false);
const description = ref('');
const tagIds = ref<number[]>([]);
const request = new AbortController();
const currentUrl = computed(
    () =>
        list.value[slide.value]?.url ??
        list.value[slide.value]?.minified_url ??
        props.image.minified_url,
);

onMounted(async () => {
    dialog.value?.showModal();

    try {
        const data = await galleryRequest<{
            info: ImageDetails;
            list: ImageDetails[];
        }>(`/images/${props.image.id}`, { signal: request.signal });
        info.value = data.info;
        list.value = data.list;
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
    () =>
        info.value &&
        'description' in info.value &&
        Array.isArray(info.value.tags),
);
function startEdit() {
    if (!canEdit.value) {
        return;
    }

    description.value = info.value?.description ?? '';
    tagIds.value = info.value?.tags?.map((tag) => tag.id) ?? [];
    editing.value = true;
}
async function save() {
    saving.value = true;
    error.value = '';

    try {
        await galleryRequest(`/images/${props.image.id}`, {
            method: 'PUT',
            body: JSON.stringify({
                description: description.value,
                tags: tagIds.value,
            }),
        });

        if (info.value) {
            info.value.description = description.value;
            info.value.tags = props.tags.filter((tag) =>
                tagIds.value.includes(tag.id),
            );
        }

        editing.value = false;
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Unable to save image.';
    } finally {
        saving.value = false;
    }
}
async function remove() {
    saving.value = true;
    error.value = '';

    try {
        await galleryRequest(`/images/${props.image.id}`, { method: 'DELETE' });
        emit('deleted', props.image.id);
        emit('close');
    } catch (reason) {
        error.value =
            reason instanceof Error
                ? reason.message
                : 'Unable to delete image.';
    } finally {
        saving.value = false;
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
        @click="(event) => event.target === dialog && !saving && emit('close')"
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
            :alt="info?.description ?? 'Image preview'"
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
                <label for="image-description">Description</label>
                <textarea
                    id="image-description"
                    v-model="description"
                    rows="3"
                    :disabled="saving"
                ></textarea>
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
                <p v-if="info.description" class="preview-description">
                    {{ info.description }}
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
                        Delete this image{{
                            list.length > 1 ? ' and its group' : ''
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

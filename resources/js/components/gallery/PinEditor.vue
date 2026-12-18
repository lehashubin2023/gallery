<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { useTagLayout } from '@/composables/useTagLayout';
import { galleryRequest, renameTag, tagErrorMessage } from '@/lib/gallery-api';
import {
    displayDate,
    existingImages,
    formatDateInput,
    localDate,
    parseDisplayDate,
    pinFormData,
} from '@/lib/pin-editor';
import type {
    DraftImage,
    PinDetails,
    Tag,
    UploadLimits,
} from '@/types/gallery';
import ConfirmAction from './ConfirmAction.vue';
import ConfirmTagAction from './ConfirmTagAction.vue';
import GalleryIcon from './GalleryIcon.vue';
import GalleryTag from './GalleryTag.vue';
import GalleryModal from './GalleryModal.vue';
import PhotoDropzone from './PhotoDropzone.vue';
import PinPhotos from './PinPhotos.vue';
const props = withDefaults(
    defineProps<{
        pin?: PinDetails;
        files?: File[];
        tags: Tag[];
        limits: UploadLimits;
        startWithPhotos?: boolean;
        progress?: string;
        initialTagId?: number;
    }>(),
    { files: () => [], startWithPhotos: false, progress: '' },
);
const emit = defineEmits<{
    close: [];
    saved: [lastTagId?: number];
    deleted: [];
    discarded: [];
    tagCreated: [tag: Tag];
    tagUpdated: [tag: Tag];
}>();
const ownedUrls = new Set<string>();
function makeImages(files: File[]): DraftImage[] {
    return files.map((file) => {
        const url = URL.createObjectURL(file);
        ownedUrls.add(url);

        return {
            key: crypto.randomUUID(),
            file,
            url,
        };
    });
}
const images = ref<DraftImage[]>(
    props.pin ? existingImages(props.pin) : makeImages(props.files),
);
const title = ref(props.pin?.title ?? props.files[0]?.name ?? '');
const date = ref(props.pin?.date ?? localDate());
const tagIds = ref(
    props.pin?.tags.map((tag) => tag.id) ??
        (props.initialTagId ? [props.initialTagId] : []),
);
const availableTags = ref(props.tags.map((tag) => ({ ...tag })));
const screen = ref<'editor' | 'photos' | 'drop'>(
    props.startWithPhotos ? 'photos' : 'editor',
);
const photos = ref<InstanceType<typeof PinPhotos>>();
const busy = ref(false);
const error = ref('');
const editingTitle = ref(false);
const editingDate = ref(false);
const titleInput = ref<HTMLTextAreaElement>();
const dateInput = ref<HTMLInputElement>();
const dateText = ref(displayDate(date.value));
const confirmationTitles = {
    save: 'Want to save your changes?',
    leave: 'Go back? Your changes won’t be saved.',
    delete: 'Sure you want to delete this post?',
    deleteLast: 'If you delete this image, you’ll also delete the post.',
};
const confirmation = ref<keyof typeof confirmationTitles | null>(null);
const creatingTag = ref(false);
const { tagList, tagsExpanded, hiddenTagIds } = useTagLayout(
    tagIds,
    availableTags,
);
const tagTitle = ref('no name');
const newTagInput = ref<HTMLInputElement>();
const pendingRename = ref<{ tag: Tag; title: string } | null>(null);
let pendingTagCreation: Promise<boolean> | null = null;
const tagError = ref('');
const tagBusy = ref(false);
const snapshot = () =>
    JSON.stringify([
        title.value,
        date.value,
        [...tagIds.value].sort((a, b) => a - b),
        images.value.map((image) => image.key),
    ]);
const initial = snapshot();
const dirty = computed(
    () => !props.pin || creatingTag.value || snapshot() !== initial,
);
const selectedTags = computed(() =>
    availableTags.value.filter((tag) => tagIds.value.includes(tag.id)),
);
const unusedTags = computed(() =>
    availableTags.value.filter((tag) => !tagIds.value.includes(tag.id)),
);
const deleting = computed(
    () =>
        confirmation.value === 'delete' || confirmation.value === 'deleteLast',
);

function requestDelete(action: 'delete' | 'deleteLast') {
    error.value = '';
    confirmation.value = action;
}
function dismissConfirmation() {
    error.value = '';
    confirmation.value = null;
}
async function editField(field: 'title' | 'date') {
    if (field === 'title') {
        editingTitle.value = true;
    } else {
        dateText.value = displayDate(date.value);
        editingDate.value = true;
    }

    await nextTick();

    if (field === 'title') {
        titleInput.value?.focus({ preventScroll: true });
    } else {
        dateInput.value?.focus({ preventScroll: true });
        dateInput.value?.select();
    }
}
async function close() {
    if (busy.value || pendingRename.value) {
        return;
    }

    if (!(await saveNewTag())) {
        return;
    }

    if (screen.value === 'photos') {
        photos.value?.goBack();

        return;
    }

    if (screen.value === 'drop') {
        screen.value = 'editor';

        return;
    }

    if (dirty.value) {
        confirmation.value = 'leave';
    } else {
        emit('close');
    }
}
function add(files: File[]) {
    images.value = [...images.value, ...makeImages(files)];
    screen.value =
        images.value.length > props.limits.max_images ? 'photos' : 'editor';
}
function inputDate(event: Event) {
    const input = event.target as HTMLInputElement;
    const deleting = (event as InputEvent).inputType?.startsWith('delete');
    const beforeCaret = input.value.slice(
        0,
        input.selectionStart ?? input.value.length,
    );
    const caret = formatDateInput(beforeCaret, deleting).length;
    dateText.value = formatDateInput(input.value, deleting);
    input.value = dateText.value;
    input.setSelectionRange(caret, caret);
}
function finishDate() {
    // Removing the input on Escape also fires blur in Chromium.
    if (editingDate.value) {
        date.value = parseDisplayDate(dateText.value) ?? date.value;
        editingDate.value = false;
    }
}
function validate() {
    error.value = '';

    if (!date.value) {
        error.value = 'Choose a date.';
    } else if (
        !images.value.length ||
        images.value.length > props.limits.max_images
    ) {
        error.value = `Keep between 1 and ${props.limits.max_images} photos.`;
    }

    return !error.value;
}
async function requestSave() {
    if (!pendingRename.value && (await saveNewTag()) && validate()) {
        confirmation.value = 'save';
    }
}
async function save() {
    if (busy.value || !validate()) {
        confirmation.value = null;

        return;
    }

    busy.value = true;
    error.value = '';

    try {
        await galleryRequest(props.pin ? `/pins/${props.pin.id}` : '/pins', {
            method: 'POST',
            body: pinFormData(
                title.value,
                date.value,
                tagIds.value,
                images.value,
                !!props.pin,
            ),
        });
        emit('saved', tagIds.value.at(-1));
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Unable to save post.';
    } finally {
        busy.value = false;
    }
}
async function remove() {
    if (!props.pin) {
        emit('discarded');

        return;
    }

    busy.value = true;
    error.value = '';

    try {
        await galleryRequest(`/pins/${props.pin.id}`, { method: 'DELETE' });
        emit('deleted');
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Unable to delete post.';
    } finally {
        busy.value = false;
    }
}
function removeTag(id: number) {
    tagIds.value = tagIds.value.filter((selected) => selected !== id);
}

async function startCreatingTag() {
    tagsExpanded.value = true;
    creatingTag.value = true;
    tagTitle.value = 'no name';
    tagError.value = '';
    await nextTick();
    newTagInput.value?.focus();
    newTagInput.value?.select();
}
function saveNewTag(): Promise<boolean> {
    if (pendingTagCreation) {
        return pendingTagCreation;
    }

    if (!creatingTag.value) {
        return Promise.resolve(true);
    }

    tagBusy.value = true;
    tagError.value = '';
    pendingTagCreation = (async () => {
        try {
            const tag = await galleryRequest<Tag>('/tags', {
                method: 'POST',
                body: JSON.stringify({
                    title: tagTitle.value.trim() || 'no name',
                }),
            });
            availableTags.value.push(tag);
            tagIds.value.push(tag.id);
            emit('tagCreated', tag);
            creatingTag.value = false;

            return true;
        } catch (reason) {
            tagError.value = tagErrorMessage(reason);

            return false;
        } finally {
            tagBusy.value = false;
            pendingTagCreation = null;
        }
    })();

    return pendingTagCreation;
}
function requestRename(tag: Tag, title: string) {
    tagError.value = '';
    pendingRename.value = { tag, title };
}
async function confirmRename() {
    if (!pendingRename.value || tagBusy.value) {
        return;
    }

    tagBusy.value = true;
    tagError.value = '';

    try {
        const { tag, title } = pendingRename.value;
        const saved = await renameTag(tag.id, title);
        availableTags.value = availableTags.value.map((item) =>
            item.id === saved.id ? saved : item,
        );
        emit('tagUpdated', saved);
        pendingRename.value = null;
    } catch (reason) {
        tagError.value = tagErrorMessage(reason);
    } finally {
        tagBusy.value = false;
    }
}
function beforeUnload(event: BeforeUnloadEvent) {
    if (dirty.value) {
        event.preventDefault();
        event.returnValue = '';
    }
}
onMounted(() => window.addEventListener('beforeunload', beforeUnload));
onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', beforeUnload);
    ownedUrls.forEach((url) => URL.revokeObjectURL(url));
});
</script>
<template>
    <GalleryModal
        class="pin-editor"
        :label="pin ? 'Edit post' : 'Create post'"
        :busy="busy || tagBusy"
        @close="close"
    >
        <PinPhotos
            v-if="screen === 'photos'"
            ref="photos"
            :images="images"
            :limits="limits"
            :make-images="makeImages"
            @delete-pin="requestDelete('deleteLast')"
            @close="screen = 'editor'"
            @apply="
                images = $event;
                screen = 'editor';
            "
        />
        <template v-else-if="screen === 'drop'">
            <button
                type="button"
                class="ui-pill ui-icon panel-back"
                aria-label="Back to post editor"
                @click="screen = 'editor'"
            >
                <GalleryIcon name="left" />
            </button>
            <PhotoDropzone :limits="limits" @files="add" />
        </template>
        <template v-else>
            <button
                type="button"
                class="ui-pill ui-icon panel-back"
                aria-label="Close post editor"
                :disabled="busy"
                @click="close"
            >
                <GalleryIcon name="left" />
            </button>
            <div class="editor-body">
                <div class="pin-editor-layout">
                    <div class="editor-photos">
                        <button
                            v-if="images.length"
                            type="button"
                            class="editor-main-photo"
                            aria-label="Manage photos"
                            @click="screen = 'photos'"
                        >
                            <img
                                :src="images[0].url"
                                :alt="title || 'Main photo'"
                            />
                        </button>
                        <button
                            v-else
                            class="empty-photo"
                            type="button"
                            @click="screen = 'drop'"
                        >
                            Add photos
                        </button>
                        <div class="editor-thumbnails">
                            <button
                                v-for="(image, index) in images.slice(1, 4)"
                                :key="image.key"
                                type="button"
                                class="photo-thumbnail"
                                :aria-label="`Manage photos, photo ${index + 2}`"
                                @click="screen = 'photos'"
                            >
                                <img
                                    :src="image.url"
                                    :alt="`Photo ${index + 2}`"
                                />
                            </button>
                            <button
                                v-if="images.length > 4"
                                type="button"
                                class="photo-thumbnail more-photos"
                                aria-label="Manage all photos"
                                @click="screen = 'photos'"
                            >
                                +{{ images.length - 4 }}
                            </button>
                            <button
                                v-else-if="images.length < limits.max_images"
                                type="button"
                                class="photo-thumbnail more-photos"
                                aria-label="Add photos"
                                @click="screen = 'drop'"
                            >
                                <GalleryIcon name="plus" />
                            </button>
                        </div>
                    </div>
                    <div class="editor-fields">
                        <div class="editor-metadata">
                            <div class="editor-field">
                                <label for="pin-editor-title">Name</label>
                                <textarea
                                    v-if="editingTitle"
                                    id="pin-editor-title"
                                    ref="titleInput"
                                    v-model="title"
                                    class="inline-field inline-title"
                                    rows="1"
                                    maxlength="5000"
                                    :disabled="busy"
                                    @blur="editingTitle = false"
                                    @keydown.esc.stop.prevent="
                                        editingTitle = false
                                    "
                                ></textarea>
                                <div v-else class="inline-display editor-name">
                                    <span>{{ title || 'Untitled' }}</span
                                    ><button
                                        type="button"
                                        class="edit-field-button"
                                        aria-label="Edit title"
                                        :disabled="busy"
                                        @click="editField('title')"
                                    >
                                        <GalleryIcon name="edit" />
                                    </button>
                                </div>
                            </div>
                            <div class="editor-field">
                                <label for="pin-editor-date">Date</label>
                                <div class="editor-date-value">
                                    <input
                                        v-if="editingDate"
                                        id="pin-editor-date"
                                        ref="dateInput"
                                        :value="dateText"
                                        @input="inputDate"
                                        class="inline-field inline-date"
                                        type="text"
                                        placeholder="DD/MM/YY"
                                        inputmode="numeric"
                                        aria-label="Date, DD/MM/YYYY"
                                        maxlength="10"
                                        size="10"
                                        :disabled="busy"
                                        @blur="finishDate"
                                        @keydown.enter.stop.prevent="finishDate"
                                        @keydown.esc.stop.prevent="
                                            editingDate = false
                                        "
                                    />
                                    <div v-else class="inline-display">
                                        <time :datetime="date">{{
                                            displayDate(date) +
                                            (date === localDate()
                                                ? ' (today)'
                                                : '')
                                        }}</time
                                        ><button
                                            type="button"
                                            class="edit-field-button"
                                            aria-label="Edit date"
                                            :disabled="busy"
                                            @click="editField('date')"
                                        >
                                            <GalleryIcon name="edit" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="editor-tag-field">
                            <span class="field-label">Tags</span>
                            <div
                                ref="tagList"
                                id="pin-editor-tags"
                                class="editor-tag-list"
                                :class="{ 'is-expanded': tagsExpanded }"
                                aria-label="Post tags"
                            >
                                <GalleryTag
                                    v-for="tag in selectedTags"
                                    v-show="!hiddenTagIds.includes(tag.id)"
                                    :data-editor-tag="tag.id"
                                    :key="tag.id"
                                    class="editor-tag"
                                    :tag="tag"
                                    selected
                                    manageable
                                    :disabled="busy || tagBusy"
                                    :toggle-label="`Remove ${tag.title} from post`"
                                    :remove-label="`Remove ${tag.title} from post`"
                                    @toggle="removeTag(tag.id)"
                                    @delete="removeTag(tag.id)"
                                    @rename="requestRename(tag, $event)"
                                />
                                <input
                                    v-if="creatingTag"
                                    ref="newTagInput"
                                    v-model="tagTitle"
                                    class="ui-pill tag-input editor-new-tag"
                                    :style="{
                                        width: `${Math.min(32, Math.max(3, tagTitle.length)) + 4}ch`,
                                    }"
                                    aria-label="New tag name"
                                    maxlength="255"
                                    :disabled="tagBusy"
                                    @blur="saveNewTag"
                                    @keydown.enter.stop.prevent="
                                        newTagInput?.blur()
                                    "
                                    @keydown.esc.stop.prevent="
                                        creatingTag = false;
                                        tagError = '';
                                    "
                                />
                                <GalleryTag
                                    v-for="tag in unusedTags"
                                    v-show="!hiddenTagIds.includes(tag.id)"
                                    :data-editor-tag="tag.id"
                                    :key="tag.id"
                                    class="editor-tag editor-tag--available"
                                    :tag="tag"
                                    :selected="false"
                                    manageable
                                    :removable="false"
                                    :disabled="
                                        busy || tagBusy || tagIds.length >= 100
                                    "
                                    :toggle-label="`Add ${tag.title} to post`"
                                    @toggle="tagIds.push(tag.id)"
                                    @rename="requestRename(tag, $event)"
                                />
                                <button
                                    v-if="hiddenTagIds.length"
                                    type="button"
                                    class="ui-pill editor-more-tags"
                                    aria-expanded="false"
                                    aria-controls="pin-editor-tags"
                                    @click="tagsExpanded = true"
                                >
                                    and {{ hiddenTagIds.length }} more
                                </button>
                            </div>
                            <p
                                v-if="tagError && !pendingRename"
                                class="form-error"
                                role="alert"
                            >
                                {{ tagError }}
                            </p>
                            <button
                                type="button"
                                class="ui-pill create-tag-button"
                                :disabled="
                                    busy ||
                                    tagBusy ||
                                    creatingTag ||
                                    tagIds.length >= 100
                                "
                                @click="startCreatingTag"
                            >
                                <GalleryIcon name="plus" />create new tag
                            </button>
                        </div>
                    </div>
                </div>
                <p
                    v-if="error && !confirmation"
                    class="form-error editor-error"
                    role="alert"
                >
                    {{ error }}
                </p>
            </div>
            <div class="panel-footer editor-footer">
                <span v-if="progress" class="pin-progress" role="status">{{
                    progress
                }}</span>
                <button
                    type="button"
                    class="ui-pill"
                    :disabled="busy"
                    @click="requestDelete('delete')"
                >
                    delete
                </button>
                <button
                    type="button"
                    class="ui-pill ui-pill--dark"
                    :disabled="busy || !dirty"
                    @click="requestSave"
                >
                    {{ busy ? 'saving…' : 'save' }}
                </button>
            </div>
        </template>
        <ConfirmAction
            class="pin-confirm"
            v-if="confirmation"
            :title="confirmationTitles[confirmation]"
            :confirm-label="deleting ? 'delete' : 'save'"
            :cancel-label="confirmation === 'leave' ? 'go back' : 'cancel'"
            :busy="busy"
            :error="error"
            @dismiss="dismissConfirmation"
            @cancel="
                confirmation === 'leave' ? emit('close') : dismissConfirmation()
            "
            @confirm="deleting ? remove() : save()"
        />
        <ConfirmTagAction
            v-if="pendingRename"
            action="rename"
            :tag-title="pendingRename.tag.title"
            :saving="tagBusy"
            :error="tagError"
            @cancel="
                pendingRename = null;
                tagError = '';
            "
            @confirm="confirmRename"
        />
    </GalleryModal>
</template>

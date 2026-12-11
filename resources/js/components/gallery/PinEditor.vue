<script setup lang="ts">
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import { galleryRequest } from '@/lib/gallery-api';
import {
    displayDate,
    existingImages,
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
import ConfirmPinAction from './ConfirmPinAction.vue';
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
    }>(),
    { files: () => [], startWithPhotos: false, progress: '' },
);
const emit = defineEmits<{
    close: [];
    saved: [];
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
            previewUrl: url,
            originalUrl: url,
        };
    });
}
const images = ref<DraftImage[]>(
    props.pin ? existingImages(props.pin) : makeImages(props.files),
);
const title = ref(props.pin?.title ?? props.files[0]?.name ?? '');
const date = ref(props.pin?.date ?? localDate());
const tagIds = ref(props.pin?.tags.map((tag) => tag.id) ?? []);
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
const dateError = ref('');
const confirmation = ref<'save' | 'leave' | 'delete' | null>(null);
const creatingTag = ref(false);
const tagList = ref<HTMLElement>();
const tagsExpanded = ref(false);
const hiddenTagIds = ref<number[]>([]);
let tagObserver: ResizeObserver | undefined;
let tagWidth = 0;
let measuringTags = false;
async function measureTags() {
    if (measuringTags || !tagList.value) {
        return;
    }

    measuringTags = true;
    hiddenTagIds.value = [];
    await nextTick();
    const list = tagList.value;

    if (list && !tagsExpanded.value) {
        const nodes = [
            ...list.querySelectorAll<HTMLElement>('[data-editor-tag]'),
        ];
        const style = getComputedStyle(list);
        const width =
            list.clientWidth -
            parseFloat(style.paddingLeft) -
            parseFloat(style.paddingRight);
        let row = 1;
        let used = 0;
        const widths = nodes.map((node) => node.offsetWidth);

        for (const size of widths) {
            if (used && used + 8 + size > width) {
                row++;
                used = 0;
            }

            used += (used ? 8 : 0) + size;
        }

        if (row > 3) {
            row = 1;
            used = 0;
            const firstHidden = widths.findIndex((size) => {
                if (used && used + 8 + size > width) {
                    row++;
                    used = 0;
                }

                if (
                    row > 3 ||
                    (row === 3 && used + (used ? 8 : 0) + size + 144 > width)
                ) {
                    return true;
                }

                used += (used ? 8 : 0) + size;

                return false;
            });
            hiddenTagIds.value = nodes
                .slice(firstHidden)
                .map((node) => Number(node.dataset.editorTag));
        }
    }

    measuringTags = false;
}
watch(
    [tagList, tagsExpanded, screen, tagIds, availableTags],
    () => {
        void measureTags();
    },
    { deep: true, flush: 'post' },
);
onMounted(() => {
    void document.fonts.ready.then(measureTags);
    tagObserver = new ResizeObserver(([entry]) => {
        if (entry.contentRect.width !== tagWidth) {
            tagWidth = entry.contentRect.width;
            void measureTags();
        }
    });

    if (tagList.value) {
        tagObserver.observe(tagList.value);
    }
});
watch(
    tagList,
    (element, previous) => {
        if (previous) {
            tagObserver?.unobserve(previous);
        }

        if (element) {
            tagObserver?.observe(element);
        }
    },
    { flush: 'post' },
);
onBeforeUnmount(() => tagObserver?.disconnect());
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
const confirmationTitle = computed(() =>
    confirmation.value === 'delete'
        ? 'Sure you want to delete this?'
        : confirmation.value === 'leave'
          ? 'Go back? Your changes won’t be saved.'
          : 'Want to save your changes?',
);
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
function finishDate() {
    const parsed = parseDisplayDate(dateText.value);
    dateError.value = parsed ? '' : 'Enter a valid date as DD/MM/YYYY.';

    if (parsed) {
        date.value = parsed;
        editingDate.value = false;
    }

    return !!parsed;
}
function cancelDate() {
    dateText.value = displayDate(date.value);
    dateError.value = '';
    editingDate.value = false;
}
function validate() {
    error.value = '';

    if (editingDate.value && !finishDate()) {
        return false;
    }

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
        await galleryRequest(props.pin ? `/pins/${props.pin.id}` : '/upload', {
            method: 'POST',
            body: pinFormData(
                title.value,
                date.value,
                tagIds.value,
                images.value,
                !!props.pin,
            ),
        });
        emit('saved');
    } catch (reason) {
        error.value =
            reason instanceof Error ? reason.message : 'Unable to save pin.';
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
            reason instanceof Error ? reason.message : 'Unable to delete pin.';
    } finally {
        busy.value = false;
    }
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
            tagError.value = tagFailure(reason);

            return false;
        } finally {
            tagBusy.value = false;
            pendingTagCreation = null;
        }
    })();

    return pendingTagCreation;
}
function tagFailure(reason: unknown) {
    return reason instanceof Error
        ? reason.message === 'validation.unique'
            ? 'A tag with this name already exists.'
            : reason.message
        : 'Unable to save tag.';
}
function requestRename(tag: Tag, title: string) {
    tagError.value = '';
    pendingRename.value = { tag, title };
}
async function renameTag() {
    if (!pendingRename.value || tagBusy.value) {
        return;
    }

    tagBusy.value = true;
    tagError.value = '';

    try {
        const { tag, title } = pendingRename.value;
        const saved = await galleryRequest<Tag>(`/tags/${tag.id}`, {
            method: 'PUT',
            body: JSON.stringify({ title }),
        });
        availableTags.value = availableTags.value.map((item) =>
            item.id === saved.id ? saved : item,
        );
        emit('tagUpdated', saved);
        pendingRename.value = null;
    } catch (reason) {
        tagError.value = tagFailure(reason);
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
        :label="pin ? 'Edit pin' : 'Create pin'"
        :busy="busy || tagBusy"
        @close="close"
    >
        <PinPhotos
            v-if="screen === 'photos'"
            ref="photos"
            :images="images"
            :limits="limits"
            :make-images="makeImages"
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
                aria-label="Back to pin editor"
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
                aria-label="Close pin editor"
                :disabled="busy"
                @click="close"
            >
                <GalleryIcon name="left" />
            </button>
            <div class="editor-body">
                <span v-if="progress" class="pin-progress" role="status">{{
                    progress
                }}</span>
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
                                :src="images[0].previewUrl"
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
                                    :src="image.previewUrl"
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
                                v-else-if="
                                    images.length < 4 &&
                                    images.length < limits.max_images
                                "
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
                        <div class="editor-field">
                            <label for="pin-editor-title">Name</label>
                            <textarea
                                v-if="editingTitle"
                                id="pin-editor-title"
                                ref="titleInput"
                                v-model="title"
                                class="inline-field inline-title"
                                rows="2"
                                maxlength="5000"
                                :disabled="busy"
                                @blur="editingTitle = false"
                                @keydown.esc.stop.prevent="editingTitle = false"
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
                                    v-model="dateText"
                                    class="inline-field inline-date"
                                    type="text"
                                    placeholder="DD/MM/YYYY"
                                    maxlength="10"
                                    size="10"
                                    :aria-invalid="!!dateError"
                                    :aria-describedby="
                                        dateError ? 'pin-date-error' : undefined
                                    "
                                    required
                                    :disabled="busy"
                                    @blur="finishDate"
                                    @keydown.enter.stop.prevent="finishDate"
                                    @keydown.esc.stop.prevent="cancelDate"
                                />
                                <div v-else class="inline-display">
                                    <time :datetime="date">{{
                                        displayDate(date) +
                                        (date === localDate() ? ' (today)' : '')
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
                        <p
                            v-if="dateError"
                            id="pin-date-error"
                            class="form-error"
                            role="alert"
                        >
                            {{ dateError }}
                        </p>
                        <div class="editor-tag-field">
                            <span class="field-label">Tags</span>
                            <div
                                ref="tagList"
                                id="pin-editor-tags"
                                class="editor-tag-list"
                                :class="{ 'is-expanded': tagsExpanded }"
                                aria-label="Pin tags"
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
                                    :toggle-label="`Remove ${tag.title} from pin`"
                                    :remove-label="`Remove ${tag.title} from pin`"
                                    @toggle="
                                        tagIds = tagIds.filter(
                                            (id) => id !== tag.id,
                                        )
                                    "
                                    @delete="
                                        tagIds = tagIds.filter(
                                            (id) => id !== tag.id,
                                        )
                                    "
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
                                    :toggle-label="`Add ${tag.title} to pin`"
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
                <button
                    type="button"
                    class="ui-pill"
                    :disabled="busy"
                    @click="
                        confirmation = 'delete';
                        error = '';
                    "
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
        <ConfirmPinAction
            v-if="confirmation"
            :title="confirmationTitle"
            :confirm-label="confirmation === 'delete' ? 'delete' : 'save'"
            :cancel-label="confirmation === 'leave' ? 'go back' : 'cancel'"
            :busy="busy"
            :error="error"
            @dismiss="confirmation = null"
            @cancel="
                confirmation === 'leave' ? emit('close') : (confirmation = null)
            "
            @confirm="confirmation === 'delete' ? remove() : save()"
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
            @confirm="renameTag"
        />
    </GalleryModal>
</template>

<script setup lang="ts">
import { nextTick, ref, useId, watch } from 'vue';
import type { Tag } from '@/types/gallery';

const props = withDefaults(
    defineProps<{
        tag: Tag;
        selected: boolean;
        disabled?: boolean;
        manageable?: boolean;
        actionsMenu?: boolean;
        removable?: boolean;
        removeLabel?: string;
        toggleLabel?: string;
    }>(),
    { removable: true },
);
const emit = defineEmits<{ toggle: []; rename: [title: string]; delete: [] }>();
const editing = ref(false);
const draft = ref('');
const input = ref<HTMLInputElement | null>(null);
const trigger = ref<HTMLButtonElement>();
const menu = ref<HTMLElement>();
const menuOpen = ref(false);
const menuId = useId();
const menuPosition = ref({ left: 0, top: 0 });

function closeMenu(restoreFocus = false) {
    menuOpen.value = false;

    if (restoreFocus) {
        trigger.value?.focus({ preventScroll: true });
    }
}
async function openMenu(x: number, y: number, keyboard = false) {
    if (!props.manageable || props.disabled) {
        return;
    }

    menuPosition.value = { left: x, top: y };
    menuOpen.value = true;
    await nextTick();

    if (!menu.value) {
        return;
    }

    const rect = menu.value.getBoundingClientRect();
    menuPosition.value = {
        left: Math.max(8, Math.min(x, window.innerWidth - rect.width - 8)),
        top: Math.max(8, Math.min(y, window.innerHeight - rect.height - 8)),
    };
    const target = keyboard
        ? menu.value.querySelector<HTMLButtonElement>('button')
        : menu.value;
    target?.focus({ preventScroll: true });
}
function outsideMenu(event: PointerEvent) {
    if (!menu.value?.contains(event.target as Node)) {
        closeMenu();
    }
}
function dismissMenu() {
    closeMenu();
}
watch(menuOpen, (open, _previous, cleanup) => {
    if (!open) {
        return;
    }

    document.addEventListener('pointerdown', outsideMenu);
    window.addEventListener('scroll', dismissMenu, true);
    window.addEventListener('resize', dismissMenu);
    cleanup(() => {
        document.removeEventListener('pointerdown', outsideMenu);
        window.removeEventListener('scroll', dismissMenu, true);
        window.removeEventListener('resize', dismissMenu);
    });
});
watch(
    () => props.disabled,
    (disabled) => {
        if (disabled) {
            closeMenu();
        }
    },
);
function menuKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        closeMenu(true);
    } else if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
        event.preventDefault();
        const buttons = [
            ...(menu.value?.querySelectorAll<HTMLButtonElement>('button') ??
                []),
        ];
        const current = buttons.indexOf(
            document.activeElement as HTMLButtonElement,
        );
        const index =
            event.key === 'Home'
                ? 0
                : event.key === 'End'
                  ? buttons.length - 1
                  : current < 0
                    ? event.key === 'ArrowUp'
                        ? buttons.length - 1
                        : 0
                    : (current +
                          (event.key === 'ArrowUp' ? -1 : 1) +
                          buttons.length) %
                      buttons.length;
        buttons[index]?.focus();
    } else if (event.key === 'Tab') {
        closeMenu(true);
    }
}
function deleteTag() {
    closeMenu();
    emit('delete');
}

async function startEditing() {
    if (!props.manageable || props.disabled) {
        return;
    }

    closeMenu();
    draft.value = props.tag.title;
    editing.value = true;
    await nextTick();
    input.value?.focus();
    input.value?.select();
}
function onContextMenu(event: MouseEvent) {
    if (props.manageable) {
        event.preventDefault();

        if (props.actionsMenu) {
            const rect = trigger.value?.getBoundingClientRect();

            if (rect) {
                void openMenu(rect.left, rect.bottom + 8);
            }
        } else {
            void startEditing();
        }
    }
}
function onKeydown(event: KeyboardEvent) {
    if (!props.manageable || props.disabled) {
        return;
    }

    if (event.key === 'F2') {
        event.preventDefault();
        void startEditing();
    } else if (
        event.key === 'ContextMenu' ||
        (event.shiftKey && event.key === 'F10')
    ) {
        event.preventDefault();

        if (props.actionsMenu && trigger.value) {
            const rect = trigger.value.getBoundingClientRect();
            void openMenu(rect.left, rect.bottom + 8, true);
        } else {
            void startEditing();
        }
    }
}
function finishEditing() {
    if (!editing.value) {
        return;
    }

    editing.value = false;
    const title = draft.value.trim();

    if (title && title !== props.tag.title) {
        emit('rename', title);
    }
}
</script>
<template>
    <span
        class="gallery-tag"
        :class="{
            'gallery-tag--manageable': manageable,
            'gallery-tag--removable': manageable && removable !== false,
        }"
    >
        <input
            v-if="editing"
            ref="input"
            v-model="draft"
            class="ui-pill tag-input"
            :style="{
                width: `${Math.min(32, Math.max(3, draft.length)) + 4}ch`,
            }"
            aria-label="Rename tag"
            maxlength="255"
            @keydown.enter.stop.prevent="finishEditing"
            @keydown.esc.stop.prevent="editing = false"
            @blur="finishEditing"
        />
        <template v-else>
            <button
                type="button"
                ref="trigger"
                class="ui-pill tag-button"
                :class="{
                    'is-selected': selected && !(manageable && removable),
                }"
                :aria-pressed="selected"
                :aria-label="toggleLabel"
                :aria-haspopup="actionsMenu ? 'menu' : undefined"
                :aria-expanded="actionsMenu ? menuOpen : undefined"
                :aria-controls="actionsMenu && menuOpen ? menuId : undefined"
                :data-tag-id="tag.id"
                :disabled="disabled"
                :title="
                    manageable
                        ? actionsMenu
                            ? `${tag.title} · Right-click for options or press F2 to rename`
                            : `${tag.title} · Right-click or press F2 to rename`
                        : tag.title
                "
                @click="emit('toggle')"
                @contextmenu="onContextMenu"
                @keydown="onKeydown"
            >
                <span class="tag-title">{{ tag.title }}</span>
            </button>
            <button
                v-if="manageable && removable !== false"
                type="button"
                class="tag-delete"
                :disabled="disabled"
                :aria-label="removeLabel ?? `Delete tag ${tag.title}`"
                :title="removeLabel ?? `Delete tag ${tag.title}`"
                @click.stop="emit('delete')"
            >
                <span class="tag-close-slot"
                    ><img
                        src="/design-assets/figma/tag-close.svg"
                        alt=""
                        aria-hidden="true"
                /></span>
            </button>
        </template>
        <Teleport v-if="menuOpen" to="body">
            <div
                :id="menuId"
                ref="menu"
                class="sort-menu tag-actions-menu"
                role="menu"
                tabindex="-1"
                :aria-label="`Actions for tag ${tag.title}`"
                :style="{
                    left: `${menuPosition.left}px`,
                    top: `${menuPosition.top}px`,
                }"
                @keydown="menuKeydown"
                @contextmenu.prevent
                @focusout="
                    (event) => {
                        if (
                            menuOpen &&
                            !menu?.contains(event.relatedTarget as Node)
                        )
                            closeMenu();
                    }
                "
            >
                <button type="button" role="menuitem" @click="startEditing">
                    edit
                </button>
                <button type="button" role="menuitem" @click="deleteTag">
                    delete
                </button>
            </div>
        </Teleport>
    </span>
</template>

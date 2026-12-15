<script setup lang="ts">
import ConfirmAction from './ConfirmAction.vue';

defineProps<{
    action: 'rename' | 'delete';
    tagTitle: string;
    saving: boolean;
    error: string;
}>();
const emit = defineEmits<{ cancel: []; confirm: [] }>();
</script>
<template>
    <ConfirmAction
        :title="
            action === 'delete'
                ? 'Delete this tag?'
                : 'Want to save your changes?'
        "
        :class="{ 'confirm-dialog--delete': action === 'delete' }"
        :aria-describedby="
            action === 'delete' ? 'tag-delete-description' : undefined
        "
        :close-label="
            action === 'delete' ? 'Cancel deleting tag' : 'Cancel renaming'
        "
        :confirm-label="action === 'delete' ? 'delete' : 'save'"
        :busy="saving"
        :error="error"
        @dismiss="emit('cancel')"
        @cancel="emit('cancel')"
        @confirm="emit('confirm')"
    >
        <div v-if="action === 'delete'" id="tag-delete-description">
            <p class="confirm-tag-name">“{{ tagTitle }}”</p>
            <p class="confirm-tag-note">
                The tag will be removed from all pins.
            </p>
        </div>
    </ConfirmAction>
</template>

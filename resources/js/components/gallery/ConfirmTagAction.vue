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
                ? `Delete tag\n“${tagTitle}”?`
                : 'Want to save your changes?'
        "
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
        <p
            v-if="action === 'delete'"
            id="tag-delete-description"
            class="confirm-tag-note"
        >
            This tag will be removed from all posts.
        </p>
    </ConfirmAction>
</template>

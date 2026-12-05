<script setup lang="ts">
defineProps<{
    name: 'plus' | 'close' | 'up' | 'sort' | 'left' | 'right' | 'edit';
}>();
const paths = {
    plus: 'M12 4v16M4 12h16',
    close: 'm6 6 12 12M6 18 18 6',
    up: 'M12 21V3m-5 5 5-5 5 5',
    sort: 'M7 22V2M3 6l4-4 4 4M17 2v20m-4-4 4 4 4-4',
    left: 'm15 4-8 8 8 8',
    right: 'm9 4 8 8-8 8',
    edit: 'm16 3 5 5-13 13H3v-5L16 3ZM13 6l5 5',
};
</script>
<template>
    <svg
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.3"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path :d="paths[name]" />
    </svg>
</template>

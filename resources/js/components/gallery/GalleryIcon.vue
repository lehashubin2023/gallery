<script setup lang="ts">
defineProps<{
    name:
        | 'plus'
        | 'close'
        | 'up'
        | 'sort'
        | 'left'
        | 'right'
        | 'edit'
        | 'expand'
        | 'move';
}>();
const paths = {
    expand: 'M14 3h7v7M21 3l-8 8M10 21H3v-7M3 21l8-8',
    plus: 'M12 4v16M4 12h16',
    close: 'm6 6 12 12M6 18 18 6',
    up: 'M12 21V3m-5 5 5-5 5 5',
    sort: 'M7 22V2M3 6l4-4 4 4M17 2v20m-4-4 4 4 4-4',
    left: 'm15 4-8 8 8 8',
    right: 'm9 4 8 8-8 8',
    edit: 'M14 2.91382L4.34483 12.569L1.2069 13.2931L1.93103 10.1552L11.5862 0.500025L14 2.91382Z',
    move: 'M9 3H3v6M3 3l6 6M15 3h6v6M21 3l-6 6M3 15v6h6M3 21l6-6M21 15v6h-6M21 21l-6-6',
};
</script>
<template>
    <img
        v-if="name === 'up' || name === 'expand' || name === 'close'"
        class="gallery-icon-asset"
        :class="'gallery-icon-asset--' + name"
        :src="
            '/design-assets/figma/' +
            (name === 'up'
                ? 'move-up'
                : name === 'expand'
                  ? 'expand'
                  : 'tag-close') +
            '.svg'
        "
        alt=""
        aria-hidden="true"
    />
    <svg
        v-else
        :viewBox="name === 'edit' ? '0 0 15 15' : '0 0 24 24'"
        fill="none"
        stroke="currentColor"
        :stroke-width="name === 'edit' ? 1 : 1.3"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <path :d="paths[name]" />
    </svg>
</template>

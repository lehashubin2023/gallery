<script setup lang="ts">
defineProps<{
    name:
        | 'plus'
        | 'close'
        | 'clear'
        | 'up'
        | 'sort'
        | 'left'
        | 'right'
        | 'edit'
        | 'expand'
        | 'move';
}>();
</script>
<template>
    <span
        class="gallery-icon-asset"
        :class="'gallery-icon-asset--' + name"
        :style="{
            maskImage: `url(/design-assets/figma/${name === 'up' ? 'move-up' : name}.svg)`,
        }"
        aria-hidden="true"
    ></span>
</template>

<script setup>
defineEmits(['click']);
</script>

<template>
    <button
        @click="$emit('click')"
        class="inline-flex cursor-pointer items-center gap-1.5 text-gray-400 no-underline transition-all hover:text-gray-900"
    >
        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
    </button>
</template>

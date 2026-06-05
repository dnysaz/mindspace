<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gray-100 p-6">
        <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white px-8 py-9">
            <div class="mb-7 flex flex-col items-center">
                <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-accent text-xl font-extrabold text-white">MS</div>
                <h1 class="text-xl font-bold tracking-tight text-gray-900">MindSpace</h1>
            </div>
            <slot />
        </div>
    </div>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ stats: Object });

function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    const now = new Date();
    const diff = now - d;
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));

    if (days === 0) return 'Today';
    if (days === 1) return 'Yesterday';
    if (days < 7) return `${days} days ago`;

    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = String(d.getFullYear()).slice(-2);
    return `${day}/${month}/${year}`;
}

function truncate(text, len) {
    if (!text) return '';
    return text.length > len ? text.slice(0, len) + '...' : text;
}
</script>

<template>
    <Head title="Dashboard" />
    <AuthenticatedLayout>
        <div class="pt-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900">Dashboard</h1>
                    <p class="mt-1 text-sm text-gray-500">Welcome back, {{ $page.props.auth.user.name }}!</p>
                </div>
                <Link
                    :href="route('notes.create')"
                    class="inline-flex w-fit cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light"
                >
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    New Note
                </Link>
            </div>
        </div>

        <div class="py-6 pb-9">
            <!-- Stats Grid -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <!-- Notes -->
                <div class="group rounded-xl border border-gray-200 bg-white p-5 transition-all hover:border-gray-300">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-accent/10 text-accent">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zM6 20V4h7v5h5v11H6z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-medium uppercase tracking-wider text-gray-400">Notes</div>
                            <div class="mt-0.5 text-2xl font-bold tracking-tight text-gray-900">{{ stats.notes_count }}</div>
                        </div>
                    </div>

                </div>

                <!-- Projects -->
                <div class="group rounded-xl border border-gray-200 bg-white p-5 transition-all hover:border-gray-300">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-orange-50 text-orange-500">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-medium uppercase tracking-wider text-gray-400">Projects</div>
                            <div class="mt-0.5 text-2xl font-bold tracking-tight text-gray-900">{{ stats.projects_count }}</div>
                        </div>
                    </div>

                </div>

                <!-- Total Lists -->
                <div class="group rounded-xl border border-gray-200 bg-white p-5 transition-all hover:border-gray-300">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-500">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 14l2 2 4-4"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-medium uppercase tracking-wider text-gray-400">Lists</div>
                            <div class="mt-0.5 text-2xl font-bold tracking-tight text-gray-900">{{ stats.todos_total }}</div>
                        </div>
                    </div>
                </div>


            </div>

            <!-- Recent Notes & Tasks -->
            <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
                <!-- Recent Notes -->
                <div class="rounded-xl border border-gray-200 bg-white transition-all">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                        <h3 class="flex items-center gap-2 text-sm font-bold text-gray-900">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" class="text-accent"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zM6 20V4h7v5h5v11H6z"/></svg>
                            Recent Notes
                        </h3>
                        <Link :href="route('notes.index')" class="text-xs font-semibold text-accent hover:text-accent-light">View all</Link>
                    </div>
                    <div v-if="stats.recent_notes.length" class="divide-y divide-gray-50 px-5 py-2">
                        <Link
                            v-for="note in stats.recent_notes"
                            :key="note.id"
                            :href="route('notes.edit', note.id)"
                            class="group flex items-start gap-3 py-3 transition-all"
                        >
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-accent/5 text-accent transition-colors group-hover:bg-accent/10">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zM6 20V4h7v5h5v11H6z"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-gray-900 group-hover:text-accent">{{ note.title || 'Untitled' }}</p>
                                <p v-if="note.content" class="mt-0.5 text-xs leading-relaxed text-gray-400 line-clamp-2">{{ truncate(note.content, 80) }}</p>
                                <p class="mt-0.5 text-[11px] text-gray-400">{{ formatDate(note.created_at) }}</p>
                            </div>
                        </Link>
                    </div>
                    <div v-else class="px-5 py-12 text-center">
                        <div class="mb-3 text-3xl opacity-30">📝</div>
                        <p class="mb-4 text-sm text-gray-400">No notes yet</p>
                        <Link :href="route('notes.create')" class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light">Create note</Link>
                    </div>
                </div>

                <!-- Recent Lists -->
                <div class="rounded-xl border border-gray-200 bg-white transition-all">
                    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                        <h3 class="flex items-center gap-2 text-sm font-bold text-gray-900">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-blue-500"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 14l2 2 4-4"/></svg>
                            Recent Lists
                        </h3>
                        <Link :href="route('todos.index')" class="text-xs font-semibold text-blue-500 hover:text-blue-600">View all</Link>
                    </div>
                    <div v-if="stats.recent_todos.length" class="divide-y divide-gray-50 px-5 py-2">
                        <Link
                            v-for="todo in stats.recent_todos"
                            :key="todo.id"
                            :href="route('todos.show', todo.id)"
                            class="group flex items-center gap-3 py-3 transition-all"
                        >
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-blue-50 text-blue-500 transition-colors group-hover:bg-blue-100">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-gray-900 group-hover:text-accent">{{ todo.title }}</p>
                                <p class="mt-0.5 text-[11px] text-gray-400">
                                    {{ todo.items?.length || 0 }} item{{ (todo.items?.length || 0) !== 1 ? 's' : '' }}
                                    <span v-if="todo.items?.length > 0" class="ml-2">
                                        {{ todo.items.filter(i => i.is_completed).length }}/{{ todo.items.length }} done
                                    </span>
                                </p>
                            </div>
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0 text-gray-300 transition-colors group-hover:text-accent"><path d="M9 18l6-6-6-6"/></svg>
                        </Link>
                    </div>
                    <div v-else class="px-5 py-12 text-center">
                        <div class="mb-3 text-3xl opacity-30">📋</div>
                        <p class="mb-4 text-sm text-gray-400">No lists yet</p>
                        <Link :href="route('todos.index')" class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light">Create list</Link>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

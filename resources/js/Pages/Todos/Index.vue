<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ todos: Array });

// ── Sticky note colors (same as /notes) ──
const noteColors = [
    'from-yellow-100 to-yellow-50',
    'from-pink-100 to-pink-50',
    'from-blue-100 to-blue-50',
    'from-green-100 to-green-50',
    'from-purple-100 to-purple-50',
    'from-orange-100 to-orange-50',
];

const pinColors = [
    'bg-red-400', 'bg-pink-400', 'bg-blue-400',
    'bg-green-400', 'bg-purple-400', 'bg-orange-400',
];

// ── New List Modal ──
const showNewList = ref(false);
const newListForm = useForm({ title: '' });

function openNewList() {
    newListForm.reset();
    showNewList.value = true;
}

function createList() {
    newListForm.post(route('todos.store'), {
        onSuccess: () => {
            showNewList.value = false;
            newListForm.reset();
        },
    });
}

// ── Delete list ──
const deletingListId = ref(null);

function confirmDeleteList(id) {
    deletingListId.value = id;
}

function executeDeleteList() {
    if (!deletingListId.value) return;
    const id = deletingListId.value;

    fetch(route('todos.destroy', id), {
        method: 'DELETE',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
        },
    })
    .then(() => {
        deletingListId.value = null;
        router.reload({ preserveState: true, preserveScroll: true });
    })
    .catch(() => {
        deletingListId.value = null;
    });
}

function cancelDeleteList() {
    deletingListId.value = null;
}

// ── Date ──
function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = String(d.getFullYear()).slice(-2);
    return `${day}-${month}-${year}`;
}
</script>

<template>
    <Head title="Todos" />
    <AuthenticatedLayout>
        <!-- Header -->
        <div class="pt-7">                <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold tracking-tight text-gray-900">Todos</h1>
                <div class="flex items-center gap-2">
                    <button
                        @click="openNewList"
                        class="inline-flex w-fit cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light"
                    >
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                        <span class="hidden sm:inline">New List</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="py-6 pb-9">
            <!-- Section heading -->
            <div>
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">All Lists</h2>

                <!-- List Cards Grid -->
                <div v-if="todos.length" class="grid grid-cols-2 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                <div
                    v-for="(todo, idx) in todos"
                    :key="todo.id"
                    class="group relative"
                >
                    <!-- Delete button (top-right corner) -->
                    <button
                        @click.stop="confirmDeleteList(todo.id)"
                        class="absolute -right-1.5 -top-1.5 z-40 cursor-pointer rounded-full bg-white p-1 text-gray-400 transition-all hover:bg-red-50 hover:text-red-500"
                    >
                        <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                    </button>

                    <!-- Sticky Note Card -->
                    <Link
                        :href="route('todos.show', todo.id)"
                        class="relative flex cursor-pointer flex-col rounded-lg border border-gray-200/60 bg-gradient-to-br p-2.5 pt-5 transition-all duration-200 hover:z-20 hover:border-gray-300/80 aspect-[4/5]"
                        :class="noteColors[idx % noteColors.length]"
                    >
                        <!-- Push pin -->
                        <div class="absolute -top-1 left-1/2 z-30 -translate-x-1/2 transition-all duration-200 group-hover:opacity-80">
                            <div class="h-3.5 w-3.5 rounded-full" :class="pinColors[idx % pinColors.length]"></div>
                            <div class="mx-auto -mt-0.5 h-2 w-[2px] rounded-full bg-gray-400 opacity-40"></div>
                        </div>

                        <!-- Folded corner -->
                        <div class="absolute right-0 top-0 h-6 w-6 overflow-hidden rounded-bl-lg rounded-tr-lg">
                            <div class="h-full w-full bg-black/5"></div>
                        </div>

                        <h3 class="text-xs font-semibold leading-snug text-gray-800 line-clamp-3">
                            {{ todo.title }}
                        </h3>

                        <div class="mt-auto flex flex-col">
                            <div class="mt-1 text-[10px] text-gray-500">
                                {{ todo.items?.length || 0 }} item{{ todo.items?.length !== 1 ? 's' : '' }}
                                <span v-if="todo.items?.length" class="ml-1">
                                    · {{ todo.items.filter(i => i.is_completed).length }} done
                                </span>
                            </div>
                            <div class="mt-2 flex items-center gap-1 text-[10px] text-gray-400">
                                <svg viewBox="0 0 24 24" width="9" height="9" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14z"/></svg>
                                {{ formatDate(todo.created_at) }}
                            </div>
                        </div>
                    </Link>
                </div>
            </div>

            <!-- Empty state -->
            <div v-else class="flex flex-col items-center justify-center rounded-xl border border-gray-200 bg-white py-20 text-center">
                <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-accent/10">
                    <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor" class="text-accent">
                        <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/>
                    </svg>
                </div>
                <p class="mb-1 text-base font-medium text-gray-500">No lists yet</p>
                <p class="mb-6 text-sm text-gray-400">Create your first list to get started</p>
                <button
                    @click="openNewList"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light"
                >
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    New List
                </button>
            </div>
            </div>
        </div>

        <!-- New List Modal Overlay -->
        <div v-if="showNewList" class="fixed inset-0 z-40 bg-black/40" @click="showNewList = false"></div>

        <!-- New List Modal -->
        <div v-if="showNewList" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-accent/10 text-accent">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">New List</h3>
                <p class="mt-1 text-sm text-gray-500">Create a new todo list.</p>

                <form @submit.prevent="createList" class="mt-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Title</label>
                        <input
                            v-model="newListForm.title"
                            type="text"
                            placeholder="e.g. Groceries, Reading List..."
                            required
                            autofocus
                            class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition-all focus:border-accent focus:ring-3 focus:ring-accent/20"
                        />
                        <p v-if="newListForm.errors.title" class="mt-1 text-xs text-red-500">{{ newListForm.errors.title }}</p>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button
                            type="submit"
                            :disabled="newListForm.processing"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-5 py-2.5 text-sm font-semibold text-white transition-all hover:bg-accent-light disabled:opacity-50"
                        >
                            <svg v-if="newListForm.processing" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            {{ newListForm.processing ? 'Creating...' : 'Create List' }}
                        </button>
                        <button
                            @click="showNewList = false"
                            type="button"
                            class="cursor-pointer text-sm font-semibold text-gray-500 hover:text-gray-900"
                        >
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete List Modal Overlay -->
        <div v-if="deletingListId" class="fixed inset-0 z-40 bg-black/40" @click="cancelDeleteList"></div>

        <!-- Delete List Modal -->
        <div v-if="deletingListId" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Delete List</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Are you sure you want to delete this list and all its items? This action cannot be undone.
                </p>
                <div class="mt-6 flex items-center gap-2">
                    <button
                        @click="executeDeleteList"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-semibold text-white transition-all hover:bg-red-600"
                    >
                        Delete
                    </button>
                    <button
                        @click="cancelDeleteList"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                    >
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

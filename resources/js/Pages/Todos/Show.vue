<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BackButton from '@/Components/BackButton.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue';
import { jsPDF } from 'jspdf';

const props = defineProps({ todo: Object });

// ── Add item ──
const newItemInput = ref('');

function addItem() {
    const title = newItemInput.value.trim();
    if (!title) return;

    fetch(route('todos.items.store', props.todo.id), {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
        },
        body: JSON.stringify({ title }),
    })
    .then(r => r.json())
    .then(() => {
        newItemInput.value = '';
        router.reload({ preserveState: true, preserveScroll: true });
    })
    .catch(() => {});
}

// ── Inline edit ──
const editingItem = ref(null);
const editValue = ref('');

function startEdit(item) {
    editingItem.value = item.id;
    editValue.value = item.title;
    nextTick(() => {
        const el = document.querySelector(`[data-edit-id="${item.id}"]`);
        el?.focus();
        el?.select();
    });
}

function saveEdit(itemId, originalTitle) {
    if (!editingItem.value) return;
    const title = editValue.value.trim();
    if (!title || title === originalTitle) {
        editingItem.value = null;
        return;
    }

    fetch(route('todos.items.update', [props.todo.id, itemId]), {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
        },
        body: JSON.stringify({ title }),
    })
    .then(r => r.json())
    .then(() => {
        editingItem.value = null;
        router.reload({ preserveState: true, preserveScroll: true });
    })
    .catch(() => {
        editingItem.value = null;
    });
}

function cancelEdit() {
    editingItem.value = null;
}

// ── Toggle ──
function toggleItem(itemId) {
    fetch(route('todos.items.toggle', [props.todo.id, itemId]), {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
        },
    })
    .then(() => {
        router.reload({ preserveState: true, preserveScroll: true });
    })
    .catch(() => {});
}

// ── Delete ──
function deleteItem(itemId) {
    fetch(route('todos.items.destroy', [props.todo.id, itemId]), {
        method: 'DELETE',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
        },
    })
    .then(() => {
        router.reload({ preserveState: true, preserveScroll: true });
    })
    .catch(() => {});
}

// ── Reactive stats ──
const totalItems = computed(() => props.todo.items?.length || 0);
const completedItems = computed(() => props.todo.items?.filter(i => i.is_completed).length || 0);

// ── Delete list ──
const showDeleteModal = ref(false);

function confirmDeleteList() {
    showDeleteModal.value = true;
}

function executeDeleteList() {
    fetch(route('todos.destroy', props.todo.id), {
        method: 'DELETE',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
        },
    })
    .then(() => {
        router.visit(route('todos.index'));
    })
    .catch(() => {
        showDeleteModal.value = false;
    });
}

function cancelDeleteList() {
    showDeleteModal.value = false;
}

// ── 3-dot menu ──
const showMenu = ref(false);
const menuRef = ref(null);

function toggleMenu() {
    showMenu.value = !showMenu.value;
}

function onClickOutside(e) {
    if (menuRef.value && !menuRef.value.contains(e.target)) {
        showMenu.value = false;
    }
}

onMounted(() => {
    document.addEventListener('click', onClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', onClickOutside);
});

// ── Share modal (link  QR code) ──
const showShareModal = ref(false);
const shareUrl = ref('');
const shareCopied = ref(false);

function getListText() {
    const items = props.todo.items || [];
    const lines = items.map((item, i) => {
        const check = item.is_completed ? '[x]' : '[ ]';
        return `${i + 1}. ${check} ${item.title}`;
    });
    return `${props.todo.title}\n${'='.repeat(props.todo.title.length)}\n\n${lines.join('\n')}`;
}

function openShare() {
    if (props.todo.share_token) {
        shareUrl.value = route('shared.todo', props.todo.share_token);
        showShareModal.value = true;
    } else {
        fetch(route('todos.share', props.todo.id), {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
            },
        })
        .then(r => r.json())
        .then((data) => {
            shareUrl.value = data.url;
            props.todo.share_token = data.token;
            showShareModal.value = true;
        })
        .catch(() => {});
    }
}

function copyShareLink() {
    navigator.clipboard.writeText(shareUrl.value).then(() => {
        shareCopied.value = true;
        setTimeout(() => { shareCopied.value = false; }, 2000);
    });
}

function closeShare() {
    showShareModal.value = false;
    shareCopied.value = false;
}

// ── Save as TXT ──
function saveAsTxt() {
    const text = getListText();
    const blob = new Blob([text], { type: 'text/plain' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = (props.todo.title || 'list') + '.txt';
    a.click();
    URL.revokeObjectURL(url);
}

// ── Save as PDF ──
function saveAsPdf() {
    const doc = new jsPDF({ unit: 'pt', format: 'a4' });
    const pageW = doc.internal.pageSize.getWidth();
    const margin = 60;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(20);
    doc.text(props.todo.title || 'Todo List', pageW / 2, margin, { align: 'center' });

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(11);

    const items = props.todo.items || [];
    const textLines = items.map((item, i) => {
        const check = item.is_completed ? '●' : '○';
        return `${check} ${item.title}`;
    });
    const text = textLines.join('\n');
    const lines = doc.splitTextToSize(text, pageW - margin * 2);
    doc.text(lines, margin, margin + 50);

    window.open(doc.output('bloburl'), '_blank');
}
</script>

<template>
    <Head :title="todo.title" />
    <AuthenticatedLayout>
        <div class="relative flex h-[calc(100vh-65px)] flex-col">
            <!-- Top bar -->
            <div class="flex shrink-0 items-center justify-between border-b border-gray-200/50 bg-gray-100 px-1 py-3">
                <div class="flex min-w-0 items-center gap-2">
                    <BackButton @click="router.visit(route('todos.index'))" />
                    <h1 class="truncate text-base font-bold tracking-tight text-gray-900 sm:text-lg">{{ todo.title }}</h1>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <span class="hidden text-xs text-gray-400 sm:inline">{{ completedItems }}/{{ totalItems }} done</span>

                    <!-- 3-dot menu -->
                    <div ref="menuRef" class="relative">
                        <button
                            type="button"
                            @click="toggleMenu"
                            class="inline-flex cursor-pointer items-center justify-center rounded-lg p-1.5 text-gray-400 transition-all hover:bg-gray-200 hover:text-gray-600"
                        >
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>
                        </button>
                        <div v-if="showMenu" class="absolute right-0 top-full z-50 mt-1 min-w-[180px] rounded-xl border border-gray-200 bg-white py-1">
                            <button
                                @click="openShare(); showMenu = false"
                                class="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition-all hover:bg-gray-50"
                            >
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" class="text-gray-400"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92s2.92-1.31 2.92-2.92-1.31-2.92-2.92-2.92z"/></svg>
                                Share
                            </button>
                            <button
                                @click="saveAsTxt(); showMenu = false"
                                class="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition-all hover:bg-gray-50"
                            >
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" class="text-gray-400"><path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm-1 7V3.5L18.5 9H13zM6 20V4h5v7h7v9H6z"/></svg>
                                Save as TXT
                            </button>
                            <button
                                @click="saveAsPdf(); showMenu = false"
                                class="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition-all hover:bg-gray-50"
                            >
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" class="text-gray-400"><path d="M20 2H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-8.5 7.5c0 .83-.67 1.5-1.5 1.5H9v2H7.5V7H10c.83 0 1.5.67 1.5 1.5v1zm5 0c0 .83-.67 1.5-1.5 1.5h-2.5V7H15c.83 0 1.5.67 1.5 1.5v1zm-6.5 0V9h-1v1h1zm5 0V9h-1v1h1zM3 6H1v16c0 1.1.9 2 2 2h14v-2H3V6z"/></svg>
                                Save as PDF
                            </button>
                        </div>
                    </div>

                    <button
                        @click="confirmDeleteList"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-gray-400 transition-all hover:bg-red-50 hover:text-red-500"
                    >
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                    </button>
                </div>
            </div>

            <!-- Scrollable content area -->
            <div class="flex-1 overflow-y-auto bg-gray-100">
                <div                        class="mx-auto w-full max-w-3xl bg-white px-4 py-6 sm:px-8 min-h-full pb-24">
                    <!-- Progress bar -->
                    <div v-if="totalItems > 0" class="mb-6">
                        <div class="flex items-center justify-between text-xs text-gray-400">
                            <span>{{ totalItems }} item{{ totalItems !== 1 ? 's' : '' }}</span>
                            <span>{{ Math.round(completedItems / totalItems * 100) }}%</span>
                        </div>
                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-gray-100">
                            <div
                                class="h-full rounded-full bg-accent transition-all duration-500"
                                :style="{ width: (completedItems / totalItems * 100) + '%' }"
                            ></div>
                        </div>
                    </div>

                    <!-- Items list -->
                    <div v-if="todo.items?.length" class="space-y-1 pb-4">
                        <div
                            v-for="item in todo.items"
                            :key="item.id"
                            class="group flex items-center gap-3 rounded-xl px-4 py-3 transition-all hover:bg-gray-50"
                        >
                            <!-- Circle Checkbox -->
                            <button
                                @click="toggleItem(item.id)"
                                class="flex h-5 w-5 shrink-0 cursor-pointer items-center justify-center rounded-full border-2 transition-all"
                                :class="item.is_completed ? 'border-accent bg-accent' : 'border-gray-300 hover:border-accent'"
                            >
                                <svg v-if="item.is_completed" viewBox="0 0 24 24" width="12" height="12" fill="white"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                            </button>

                            <!-- Title (inline edit) -->
                            <div class="min-w-0 flex-1">
                                <input
                                    v-if="editingItem === item.id"
                                    :data-edit-id="item.id"
                                    v-model="editValue"
                                    type="text"
                                    @keydown.enter="saveEdit(item.id, item.title)"
                                    @keydown.escape="cancelEdit"
                                    @blur="saveEdit(item.id, item.title)"
                                    class="w-full border-0 bg-transparent p-0 text-base text-gray-900 outline-none focus:ring-0"
                                />
                                <div v-else class="flex items-center gap-1.5">
                                    <span
                                        @click="startEdit(item)"
                                        :class="['block cursor-pointer text-base transition-all hover:text-accent', item.is_completed ? 'text-gray-400 line-through' : 'text-gray-900']"
                                    >
                                        {{ item.title }}
                                    </span>
                                    <svg
                                        @click="startEdit(item)"
                                        viewBox="0 0 24 24"
                                        width="14"
                                        height="14"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="shrink-0 text-gray-300 transition-all group-hover:text-accent opacity-0 group-hover:opacity-100"
                                    >
                                        <path d="M17 3a2.85 2.85 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
                                    </svg>
                                </div>
                            </div>

                            <!-- Delete item (show on hover) -->
                            <button
                                @click="deleteItem(item.id)"
                                class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-gray-500 transition-all hover:bg-red-50 hover:text-red-600 opacity-0 group-hover:opacity-100"
                            >
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Empty state -->
                    <div v-else class="flex flex-col items-center justify-center py-20 text-center">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-accent/10">
                            <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor" class="text-accent">
                                <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/>
                            </svg>
                        </div>
                        <p class="text-base font-medium text-gray-500">No items yet</p>
                        <p class="mt-1 text-sm text-gray-400">Add your first item below.</p>
                    </div>
                </div>
            </div>

            <!-- Fixed bottom input bar -->
            <div class="fixed bottom-0 left-0 right-0 z-10 border-t border-gray-200 bg-gray-100 px-4 pt-3 pb-6 sm:px-9 lg:left-60 lg:pb-8">
                <div class="mx-auto flex max-w-3xl items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-2.5 transition-all focus-within:border-accent">
                    <input
                        v-model="newItemInput"
                        type="text"
                        placeholder="Add item..."
                        @keydown.enter="addItem"
                        class="min-w-0 flex-1 border-0 bg-transparent p-0 text-base text-gray-900 outline-none focus:ring-0 placeholder:text-gray-400"
                    />
                    <button
                        @click="addItem"
                        :disabled="!newItemInput.trim()"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-white transition-all disabled:opacity-30"
                        :class="newItemInput.trim() ? 'bg-accent hover:bg-accent-light' : 'bg-gray-300'"
                    >
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Share Modal Overlay -->
        <div v-if="showShareModal" class="fixed inset-0 z-40 bg-black/40" @click="closeShare"></div>

        <!-- Share Modal -->
        <div v-if="showShareModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92s2.92-1.31 2.92-2.92-1.31-2.92-2.92-2.92z"/></svg>
                </div>
            <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Share List</h3>
            <p class="mt-1 text-sm text-gray-500">Anyone with this link can save this list to their own account.</p>

            <div class="mt-4 flex justify-center">
                <img
                    :src="`https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=${encodeURIComponent(shareUrl)}`"
                    alt="QR Code"
                    class="h-24 w-24 rounded-lg"
                />
            </div>

            <div class="mt-3 flex items-center gap-2">
                <input
                    :value="shareUrl"
                    readonly
                    @click="$event.target.select()"
                    class="min-w-0 flex-1 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-700 outline-none"
                />
                <button
                    @click="copyShareLink"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-3 py-2 text-xs font-semibold leading-none text-white transition-all hover:bg-accent-light"
                >
                    <svg v-if="shareCopied" viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                    <svg v-else viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>
                    {{ shareCopied ? 'Copied!' : 'Copy' }}
                </button>
            </div>

            <div class="mt-4 flex justify-end">
                <button
                    @click="closeShare"
                    class="cursor-pointer rounded-lg bg-transparent px-4 py-2 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                >
                    Close
                </button>
            </div>
            </div>
        </div>

        <!-- Delete List Modal Overlay -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-40 bg-black/40" @click="cancelDeleteList"></div>

        <!-- Delete List Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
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

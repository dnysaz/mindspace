<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BackButton from '@/Components/BackButton.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, computed, nextTick } from 'vue';
import axios from 'axios';

const props = defineProps({
    notes: Array,
    folders: Array,
    selectedFolder: String,
    isShared: Boolean,
});

// ── Colors & rotations for sticky notes ──
const noteColors = [
    'from-yellow-100 to-yellow-50',
    'from-pink-100 to-pink-50',
    'from-blue-100 to-blue-50',
    'from-green-100 to-green-50',
    'from-purple-100 to-purple-50',
    'from-orange-100 to-orange-50',
];

const rotations = [];

const pinColors = [
    'bg-red-400', 'bg-pink-400', 'bg-blue-400',
    'bg-green-400', 'bg-purple-400', 'bg-orange-400',
];

const notesWithStyle = computed(() =>
    props.notes.map((note, i) => ({
        ...note,
        colorClass: noteColors[i % noteColors.length],
        rotation: rotations[i % rotations.length],
        pinColor: pinColors[i % pinColors.length],
    })),
);

// ── Selection state ──
const isSelectMode = ref(false);
const selectedIds = ref(new Set());

function toggleSelect(id) {
    if (!isSelectMode.value) return;
    const s = new Set(selectedIds.value);
    if (s.has(id)) s.delete(id);
    else s.add(id);
    selectedIds.value = s;
}

function selectAll() {
    const s = new Set();
    props.notes.forEach((n) => s.add(n.id));
    selectedIds.value = s;
}

function clearSelection() {
    selectedIds.value = new Set();
    isSelectMode.value = false;
}

function enterSelectMode() {
    isSelectMode.value = true;
}

function exitSelectMode() {
    clearSelection();
}

function openNote(id) {
    if (isSelectMode.value) {
        toggleSelect(id);
    } else {
        router.visit(route('notes.edit', id));
    }
}

// ── Bulk move form ──
const moveForm = useForm({ note_ids: [], folder_id: null });

// ── Bulk delete form ──
const bulkDeleteForm = useForm({ note_ids: [] });

const selectedCount = computed(() => selectedIds.value.size);

// ── Create Folder ──
const showCreateFolder = ref(false);
const WINDOWS_FOLDER_COLOR = '#fdd835';
const folderForm = useForm({ name: '' });

function createFolder() {
    folderForm.post(route('folders.store'), {
        onSuccess: () => {
            folderForm.reset();
            showCreateFolder.value = false;
        },
    });
}

// ── Delete Folder ──
const showDeleteFolderModal = ref(false);
const deleteFolderId = ref(null);
const deleteFolderNotesCount = ref(0);
const deleteFolderName = ref('');
const deleteFolderForm = useForm({});

function confirmDeleteFolder(id) {
    const folder = props.folders.find((f) => f.id === id);
    if (!folder) return;

    deleteFolderId.value = id;
    deleteFolderName.value = folder.name;
    const count = folder.notes_count || 0;
    deleteFolderNotesCount.value = count;

    if (count === 0) {
        // Empty folder — delete langsung
        executeDeleteFolder();
    } else {
        // Ada isinya — tampilkan modal
        showDeleteFolderModal.value = true;
    }
}

function executeDeleteFolder() {
    if (!deleteFolderId.value) return;
    deleteFolderForm.delete(route('folders.destroy', deleteFolderId.value), {
        onSuccess: () => {
            showDeleteFolderModal.value = false;
            deleteFolderId.value = null;
            deleteFolderNotesCount.value = 0;
            deleteFolderName.value = '';
        },
    });
}

// ── Move to Folder Modal ──
const showMoveModal = ref(false);

function openMoveModal() {
    showMoveModal.value = true;
}

function moveToFolder(folderId) {
    moveForm.note_ids = Array.from(selectedIds.value);
    moveForm.folder_id = folderId;
    moveForm.post(route('notes.bulk-move'), {
        onSuccess: () => {
            showMoveModal.value = false;
            clearSelection();
        },
        preserveScroll: true,
    });
}

function removeFromFolder() {
    moveToFolder(null);
}

// ── Bulk Delete ──
const showDeleteConfirm = ref(false);

function confirmBulkDelete() {
    showDeleteConfirm.value = true;
}

function executeBulkDelete() {
    bulkDeleteForm.note_ids = Array.from(selectedIds.value);
    bulkDeleteForm.post(route('notes.bulk-delete'), {
        onSuccess: () => {
            showDeleteConfirm.value = false;
            clearSelection();
        },
        preserveScroll: true,
    });
}

// ── Inline folder rename ──
const editingFolderName = ref(false);
const folderNameInput = ref('');
const folderNameRef = ref(null);
const renameForm = useForm({ name: '' });

const currentFolder = computed(() => {
    if (!props.selectedFolder) return null;
    return props.folders.find((f) => f.id === props.selectedFolder) || null;
});

const currentFolderName = computed(() => {
    if (!currentFolder.value) return 'All Notes';
    return currentFolder.value.name;
});



function startRename() {
    if (!currentFolder.value) return;
    folderNameInput.value = currentFolder.value.name;
    editingFolderName.value = true;
    nextTick(() => {
        folderNameRef.value?.focus();
        folderNameRef.value?.select();
    });
}

function saveRename() {
    const name = folderNameInput.value.trim();
    if (!name || !props.selectedFolder) {
        editingFolderName.value = false;
        return;
    }
    renameForm.name = name;
    renameForm.folder_id = props.selectedFolder;
    renameForm.put(route('folders.update', props.selectedFolder), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            editingFolderName.value = false;
        },
        onError: () => {
            editingFolderName.value = false;
        },
    });
}

function cancelRename() {
    editingFolderName.value = false;
}

// ── Share ──
const showShareModal = ref(false);
const shareUrl = ref('');
const shareCopied = ref(false);

function openFolderShare() {
    if (!props.selectedFolder) return;
    const folder = props.folders.find((f) => f.id === props.selectedFolder);
    if (!folder) return;

    if (folder.share_token) {
        shareUrl.value = route('shared.folder', folder.share_token);
        showShareModal.value = true;
    } else {
        axios.post(route('folders.share', folder.id))
            .then((res) => {
                shareUrl.value = res.data.url;
                folder.share_token = res.data.token;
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

// ── Date formatter ──
function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = String(d.getFullYear()).slice(-2);
    return `${day}-${month}-${year}`;
}

// ── Folder filter ──
function filterByFolder(folderId) {
    router.visit(route('notes.index', { folder_id: folderId || null }), {
        preserveState: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Notes" />
    <AuthenticatedLayout>
        <div class="pt-7">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <BackButton v-if="selectedFolder" @click="filterByFolder(null)" />
                    <!-- Inline edittable folder title -->
                    <div v-if="selectedFolder" class="flex items-center gap-2">
                        <input
                            v-if="editingFolderName"
                            ref="folderNameRef"
                            v-model="folderNameInput"
                            type="text"
                            @keydown.enter="saveRename"
                            @keydown.escape="cancelRename"
                            @blur="saveRename"
                            class="w-48 rounded-lg border border-accent bg-white px-3 py-1.5 text-xl font-bold tracking-tight text-gray-900 outline-none transition-all"
                        />
                        <button
                            v-else
                            @click="startRename"
                            class="group inline-flex cursor-pointer items-center gap-1.5 text-2xl font-bold tracking-tight text-gray-900"
                        >
                            {{ currentFolderName }}
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" class="opacity-0 transition-opacity group-hover:opacity-40"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                        </button>
                    </div>
                    <h1 v-else class="text-2xl font-bold tracking-tight text-gray-900">Notes</h1>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        v-if="!selectedFolder"
                        @click="showCreateFolder = !showCreateFolder"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-semibold leading-none text-gray-600 no-underline transition-all hover:bg-gray-50 hover:text-gray-900"
                    >
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                        <span class="hidden sm:inline">New Folder</span>
                        <span class="sm:hidden">Folder</span>
                    </button>
                    <button
                        v-if="!isSelectMode"
                        @click="enterSelectMode"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-semibold leading-none text-gray-600 no-underline transition-all hover:bg-gray-50 hover:text-gray-900"
                    >
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                        Select
                    </button>
                    <button
                        v-if="isSelectMode"
                        @click="exitSelectMode"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-3 py-2 text-sm font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light"
                    >
                        Done
                    </button>
                    <button
                        v-if="selectedFolder"
                        @click="openFolderShare"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-semibold leading-none text-gray-600 no-underline transition-all hover:bg-gray-50 hover:text-gray-900"
                    >
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92s2.92-1.31 2.92-2.92-1.31-2.92-2.92-2.92z"/></svg>
                        <span class="hidden sm:inline">{{ folders.find(f => f.id === selectedFolder)?.share_token ? 'Shared' : 'Share Folder' }}</span>
                        <span class="sm:hidden">{{ folders.find(f => f.id === selectedFolder)?.share_token ? 'Shared' : 'Share' }}</span>
                    </button>
                    <Link
                        :href="route('notes.create', selectedFolder ? { folder_id: selectedFolder } : {})"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light"
                    >
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                        <span class="hidden sm:inline">New Note</span>
                    </Link>
                </div>
            </div>
        </div>

        <!-- Create Folder Inline Form -->
        <div v-if="showCreateFolder" class="mt-4 rounded-xl border border-gray-200 bg-white p-4">
            <form @submit.prevent="createFolder" class="flex items-center gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg" :style="{ backgroundColor: WINDOWS_FOLDER_COLOR + '30' }">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" :style="{ color: WINDOWS_FOLDER_COLOR }"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                </div>
                <input
                    v-model="folderForm.name"
                    type="text"
                    placeholder="Folder name..."
                    required
                    autofocus
                    class="min-w-0 flex-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-900 outline-none transition-all focus:border-accent focus:ring-3 focus:ring-accent/20"
                />
                <button
                    type="submit"
                    :disabled="folderForm.processing"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold leading-none text-white transition-all hover:bg-accent-light disabled:opacity-50"
                >
                    {{ folderForm.processing ? 'Creating...' : 'Create' }}
                </button>
                <button
                    @click="showCreateFolder = false"
                    type="button"
                    class="cursor-pointer text-xs font-semibold text-gray-500 hover:text-gray-900"
                >
                    Cancel
                </button>
            </form>
        </div>

        <div class="py-6 pb-9">

            <!-- Folder Grid (Google Drive style) -->
            <div v-if="!selectedFolder && folders.length" class="mb-8">
                <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">Folders</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6 xl:grid-cols-8">
                    <button
                        @click="filterByFolder(null)"
                        class="group relative flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2 p-2.5 pt-4 text-center transition-all hover:bg-accent/5 sm:gap-1.5 sm:p-4 sm:pt-5"
                        :class="!selectedFolder ? 'border-accent bg-accent/5' : 'border-transparent bg-white hover:border-gray-200'"
                    >
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-accent/10 text-accent sm:h-12 sm:w-12">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" class="sm:h-[22px] sm:w-[22px]"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                        </div>
                        <span class="text-[10px] font-semibold leading-tight text-gray-700 line-clamp-2 sm:text-[11px]">All Notes</span>
                        <span class="text-[9px] text-gray-400 sm:text-[10px]">{{ notes.length }}</span>
                    </button>

                    <button
                        v-for="folder in folders"
                        :key="folder.id"
                        @click="filterByFolder(folder.id)"
                        class="group relative flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2 p-2.5 pt-4 text-center transition-all hover:bg-accent/5 sm:gap-1.5 sm:p-4 sm:pt-5"
                        :class="selectedFolder === folder.id ? 'border-accent bg-accent/5' : 'border-transparent bg-white hover:border-gray-200'"
                    >
                        <div class="relative">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl sm:h-12 sm:w-12" :style="{ backgroundColor: WINDOWS_FOLDER_COLOR + '30' }">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" class="sm:h-[22px] sm:w-[22px]" :style="{ color: WINDOWS_FOLDER_COLOR }"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                            </div>
                            <button
                                @click.stop="confirmDeleteFolder(folder.id)"
                                class="absolute -right-1.5 -top-1.5 hidden cursor-pointer rounded-full bg-white p-0.5 text-gray-400 hover:text-red-500 group-hover:block"
                            >
                                <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                            </button>
                        </div>
                        <span class="text-[10px] font-semibold leading-tight text-gray-700 line-clamp-2 sm:text-[11px]">{{ folder.name }}</span>
                        <span class="text-[9px] text-gray-400 sm:text-[10px]">{{ folder.notes_count }} note{{ folder.notes_count !== 1 ? 's' : '' }}</span>
                    </button>
                </div>
            </div>

            <!-- Notes Section -->
            <div>
                <h2 v-if="!selectedFolder" class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    All Notes
                </h2>

                <!-- Selection Toolbar -->
                <div
                    v-if="isSelectMode && selectedCount > 0"
                    class="mb-4 flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-2.5"
                >
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-gray-700">
                        <input
                            type="checkbox"
                            :checked="selectedCount === notes.length"
                            :indeterminate="selectedCount > 0 && selectedCount < notes.length"
                            @click="selectedCount === notes.length ? clearSelection() : selectAll()"
                            class="checkbox-custom h-4 w-4"
                        />
                        {{ selectedCount }} selected
                    </label>
                    <div class="h-4 w-px bg-gray-200"></div>
                    <button
                        @click="openMoveModal"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold leading-none text-gray-600 transition-all hover:bg-gray-50 hover:text-gray-900"
                    >
                        <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>
                        Move to Folder
                    </button>
                    <button
                        @click="confirmBulkDelete"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold leading-none text-red-600 transition-all hover:bg-red-50 hover:text-red-700"
                    >
                        <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                        Delete Selected
                    </button>
                    <button
                        @click="clearSelection"
                        class="ml-auto cursor-pointer text-xs font-semibold text-gray-500 hover:text-gray-900"
                    >
                        Clear
                    </button>
                </div>

                <!-- Notes Grid -->
                <div v-if="notesWithStyle.length" class="grid grid-cols-2 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                    <div
                        v-for="(note, idx) in notesWithStyle"
                        :key="note.id"
                        class="group relative"
                        @click.stop
                    >
                        <!-- Selection Checkbox (only in select mode) -->
                        <div
                            v-if="isSelectMode"
                            class="absolute -left-1.5 -top-1.5 z-40"
                        >
                            <input
                                type="checkbox"
                                :checked="selectedIds.has(note.id)"
                                @click.stop="toggleSelect(note.id)"
                                class="checkbox-custom h-4 w-4 cursor-pointer"
                            />
                        </div>

                        <!-- Push pin -->
                        <div class="absolute -top-1 left-1/2 z-30 -translate-x-1/2 transition-all duration-200 group-hover:opacity-80">
                            <div class="h-3.5 w-3.5 rounded-full" :class="note.pinColor"></div>
                            <div class="mx-auto -mt-0.5 h-2 w-[2px] rounded-full bg-gray-400 opacity-40"></div>
                        </div>

                        <!-- Note card -->
                        <div
                            class="relative flex cursor-pointer flex-col rounded-lg border border-gray-200/60 bg-gradient-to-br p-2.5 pt-5 transition-all duration-200 hover:z-20 hover:border-gray-300/80 aspect-[4/5]"
                            :class="[note.colorClass, selectedIds.has(note.id) ? 'ring-2 ring-accent ring-offset-1' : '']"
                            :style="{ transform: `rotate(${note.rotation})` }"
                            @click="openNote(note.id)"
                        >
                            <!-- Folded corner -->
                            <div class="absolute right-0 top-0 h-6 w-6 overflow-hidden rounded-bl-lg rounded-tr-lg">
                                <div class="h-full w-full bg-black/5"></div>
                            </div>

                            <h3 class="text-xs font-semibold leading-snug text-gray-800 line-clamp-3">
                                {{ note.title }}
                            </h3>
                            <div class="mt-auto flex flex-col">
                                <p class="mt-1.5 text-[11px] leading-relaxed text-gray-600 line-clamp-4">
                                    {{ note.content || 'No content' }}
                                </p>
                                <div class="mt-2 flex items-center gap-1 text-[10px] text-gray-400">
                                    <svg viewBox="0 0 24 24" width="9" height="9" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14z"/></svg>
                                    {{ formatDate(note.created_at) }}
                                    <div v-if="note.share_token" class="group/tip relative ml-auto">
                                        <svg viewBox="0 0 24 24" width="10" height="10" fill="currentColor" class="text-blue-400"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/></svg>
                                        <div class="pointer-events-none absolute bottom-full left-1/2 z-50 -translate-x-1/2 mb-2 whitespace-nowrap rounded-md border border-gray-200 bg-white px-2 py-1 text-[10px] font-medium text-gray-600 opacity-0 transition-opacity group-hover/tip:opacity-100">
                                            Public note
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="rounded-xl border border-gray-200 bg-white py-20 text-center text-gray-400">
                    <div class="mb-4 text-6xl opacity-40">📝</div>
                    <p class="mb-2 text-base font-medium text-gray-500">
                        {{ selectedFolder ? 'No notes in this folder' : 'No notes yet' }}
                    </p>
                    <p class="mb-6 text-sm text-gray-400">
                        {{ selectedFolder ? 'Move notes here or create a new one' : 'Create your first note to get started' }}
                    </p>
                    <Link
                        :href="route('notes.create', selectedFolder ? { folder_id: selectedFolder } : {})"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light"
                    >
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                        {{ selectedFolder ? 'Create note in this folder' : 'Create your first note' }}
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Share Modal Overlay -->
    <div v-if="showShareModal" class="fixed inset-0 z-40 bg-black/40" @click="closeShare"></div>

    <!-- Share Modal -->
    <div v-if="showShareModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92s2.92-1.31 2.92-2.92-1.31-2.92-2.92-2.92z"/></svg>
            </div>
            <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Share Folder</h3>
            <p class="mt-1 text-sm text-gray-500">Anyone with this link can copy this folder and its notes to their own account.</p>

            <div class="mt-4 flex items-center gap-2">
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

    <!-- Delete Folder Modal Overlay -->
    <div v-if="showDeleteFolderModal" class="fixed inset-0 z-40 bg-black/40" @click="showDeleteFolderModal = false"></div>

    <!-- Delete Folder Modal (only shown for non-empty folders) -->
    <div v-if="showDeleteFolderModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-red-600">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
            </div>
            <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Delete Folder</h3>
            <p class="mt-1 text-sm text-gray-500">
                Folder "<strong>{{ deleteFolderName }}</strong>" has <strong>{{ deleteFolderNotesCount }} note{{ deleteFolderNotesCount !== 1 ? 's' : '' }}</strong> inside.
                Deleting this folder will also delete all of its contents.
            </p>
            <p class="mt-2 text-sm font-semibold text-red-600">This action cannot be undone.</p>
            <div class="mt-6 flex items-center gap-2">
                <button
                    @click="executeDeleteFolder"
                    :disabled="deleteFolderForm.processing"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-semibold text-white transition-all hover:bg-red-600 disabled:opacity-50"
                >
                    {{ deleteFolderForm.processing ? 'Deleting...' : 'Delete Folder & Contents' }}
                </button>
                <button
                    @click="showDeleteFolderModal = false"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Move to Folder Modal Overlay -->
    <div v-if="showMoveModal" class="fixed inset-0 z-40 bg-black/40" @click="showMoveModal = false"></div>

    <!-- Move to Folder Modal -->
    <div v-if="showMoveModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6">
            <h3 class="text-lg font-bold tracking-tight text-gray-900">Move to Folder</h3>
            <p class="mt-1 text-sm text-gray-500">Select a folder for the {{ selectedCount }} selected note(s).</p>

            <div class="mt-4 max-h-60 space-y-1 overflow-y-auto">
                <button
                    @click="removeFromFolder"
                    class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-gray-600 transition-all hover:bg-gray-50 hover:text-gray-900"
                >
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" class="text-gray-400"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    No folder (uncategorized)
                </button>
                <div class="border-t border-gray-100"></div>
                <button
                    v-for="folder in folders"
                    :key="folder.id"
                    @click="moveToFolder(folder.id)"
                    class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-gray-600 transition-all hover:bg-gray-50 hover:text-gray-900"
                >
                    <span class="h-3.5 w-3.5 shrink-0 rounded-sm" :style="{ backgroundColor: WINDOWS_FOLDER_COLOR }"></span>
                    {{ folder.name }}
                </button>
            </div>

            <div class="mt-4 flex justify-end">
                <button
                    @click="showMoveModal = false"
                    class="cursor-pointer rounded-lg bg-transparent px-4 py-2 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal Overlay -->
    <div v-if="showDeleteConfirm" class="fixed inset-0 z-40 bg-black/40" @click="showDeleteConfirm = false"></div>

    <!-- Delete Confirmation Modal -->
    <div v-if="showDeleteConfirm" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-red-600">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
            </div>
            <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Delete Notes</h3>
            <p class="mt-1 text-sm text-gray-500">
                Are you sure you want to delete {{ selectedCount }} note(s)? This action cannot be undone.
            </p>
            <div class="mt-6 flex items-center gap-2">
                <button
                    @click="executeBulkDelete"
                    :disabled="bulkDeleteForm.processing"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-semibold text-white transition-all hover:bg-red-600 disabled:opacity-50"
                >
                    {{ bulkDeleteForm.processing ? 'Deleting...' : 'Delete' }}
                </button>
                <button
                    @click="showDeleteConfirm = false"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>
</template>

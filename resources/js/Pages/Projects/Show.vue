<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, onMounted, watch, nextTick } from 'vue';

const props = defineProps({ project: Object });

// ── Edit project modal ──
const showEditModal = ref(false);
const editForm = useForm({
    name: props.project.name,
    description: props.project.description || '',
    status: props.project.status,
});

function openEdit() { showEditModal.value = true; }
function closeEdit() { showEditModal.value = false; }

function updateProject() {
    editForm.put(route('projects.update', props.project.id), {
        onSuccess: () => { showEditModal.value = false; },
    });
}

// ── Delete project ──
const showDeleteModal = ref(false);
const deleteForm = useForm({});

function confirmDelete() { showDeleteModal.value = true; }
function executeDelete() { deleteForm.delete(route('projects.destroy', props.project.id)); }
function cancelDelete() { showDeleteModal.value = false; }

// ── Reactive columns ──
const columns = ref([]);

onMounted(() => {
    if (props.project?.columns) {
        columns.value = JSON.parse(JSON.stringify(props.project.columns));
    }
});

// ── Add column ──
const showAddColumn = ref(false);
const newColumnName = ref('');
const newColInputRef = ref(null);

watch(showAddColumn, (val) => {
    if (val) nextTick(() => newColInputRef.value?.focus());
});

function addColumn() {
    const name = newColumnName.value.trim();
    if (!name) return;

    fetch(route('projects.columns.store', props.project.id), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
        body: JSON.stringify({ name }),
    })
    .then(r => r.json())
    .then(col => {
        col.cards = [];
        columns.value.push(col);
        newColumnName.value = '';
        showAddColumn.value = false;
    });
}

// ── Edit column name ──
const editingColumn = ref(null);
const editColumnName = ref('');

function startEditColumn(col) {
    editingColumn.value = col.id;
    editColumnName.value = col.name;
    nextTick(() => {
        const el = document.querySelector(`[data-col-edit="${col.id}"]`);
        el?.focus();
        el?.select();
    });
}

function saveColumnName(colId, originalName) {
    const name = editColumnName.value.trim();
    if (!name || name === originalName) { editingColumn.value = null; return; }

    fetch(route('projects.columns.update', [props.project.id, colId]), {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
        body: JSON.stringify({ name }),
    })
    .then(r => r.json())
    .then(col => {
        const idx = columns.value.findIndex(c => c.id === colId);
        if (idx >= 0) columns.value[idx].name = col.name;
        editingColumn.value = null;
    });
}

function cancelEditColumn() { editingColumn.value = null; }

// ── Delete column ──
const showDeleteColumnModal = ref(false);
const deletingColumnId = ref(null);

function confirmDeleteColumn(colId) {
    deletingColumnId.value = colId;
    showDeleteColumnModal.value = true;
}

function executeDeleteColumn() {
    const colId = deletingColumnId.value;
    if (!colId) return;

    fetch(route('projects.columns.destroy', [props.project.id, colId]), {
        method: 'DELETE',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
    })
    .then(() => {
        columns.value = columns.value.filter(c => c.id !== colId);
        showDeleteColumnModal.value = false;
        deletingColumnId.value = null;
    });
}

function cancelDeleteColumn() {
    showDeleteColumnModal.value = false;
    deletingColumnId.value = null;
}

// ── Quick delete card with confirmation ──
const showQuickDeleteModal = ref(false);
const quickDeleteTarget = ref(null); // { card, colId }

function confirmQuickDelete(card, colId) {
    quickDeleteTarget.value = { card, colId };
    showQuickDeleteModal.value = true;
}

function executeQuickDelete() {
    if (!quickDeleteTarget.value) return;
    const { card, colId } = quickDeleteTarget.value;

    fetch(route('projects.cards.destroy', [props.project.id, card.id]), {
        method: 'DELETE',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
    })
    .then(() => {
        columns.value = columns.value.map(col => {
            if (col.id === colId) {
                return { ...col, cards: col.cards.filter(c => c.id !== card.id) };
            }
            return col;
        });
        showQuickDeleteModal.value = false;
        quickDeleteTarget.value = null;
    });
}

function cancelQuickDelete() {
    showQuickDeleteModal.value = false;
    quickDeleteTarget.value = null;
}

// ── Add card ──
const addingToColumn = ref(null);
const newCardTitle = ref('');

function startAddCard(colId) {
    addingToColumn.value = colId;
    newCardTitle.value = '';
    nextTick(() => {
        const el = document.querySelector(`[data-card-input="${colId}"]`);
        el?.focus();
    });
}

function addCard(colId) {
    const title = newCardTitle.value.trim();
    if (!title) { addingToColumn.value = null; return; }

    fetch(route('projects.cards.store', [props.project.id, colId]), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
        body: JSON.stringify({ title }),
    })
    .then(r => r.json())
    .then(card => {
        columns.value = columns.value.map(col => {
            if (col.id === colId) {
                return { ...col, cards: [...col.cards, card] };
            }
            return col;
        });
        newCardTitle.value = '';
        addingToColumn.value = null;
    });
}

// ── Card detail modal ──
const showCardModal = ref(false);
const editingCard = ref(null);
const cardTitle = ref('');
const cardDescription = ref('');
const cardColumnId = ref(null);
const descriptionRef = ref(null);

function openCard(card, colId) {
    editingCard.value = card;
    cardTitle.value = card.title;
    cardDescription.value = card.description || '';
    cardColumnId.value = colId;
    moveToColumnId.value = colId;
    showCardModal.value = true;
    window.history.replaceState(null, '', '?card=' + card.id);
    nextTick(() => autoResizeTextarea());
}

function closeCard() {
    showCardModal.value = false;
    editingCard.value = null;
    window.history.replaceState(null, '', window.location.pathname);
}

// ── Restore card from URL on mount ──
onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    const cardId = params.get('card');
    if (cardId && columns.value.length) {
        for (const col of columns.value) {
            const card = (col.cards || []).find(c => c.id == cardId);
            if (card) {
                nextTick(() => openCard(card, col.id));
                break;
            }
        }
    }
});

function saveCard() {
    if (!editingCard.value) return;
    const title = cardTitle.value.trim();
    if (!title) return;

    fetch(route('projects.cards.update', [props.project.id, editingCard.value.id]), {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
        body: JSON.stringify({ title, description: cardDescription.value }),
    })
    .then(r => r.json())
    .then(updated => {
        // Update card in reactive columns
        for (const col of columns.value) {
            const idx = (col.cards || []).findIndex(c => c.id === updated.id);
            if (idx >= 0) {
                col.cards[idx] = { ...col.cards[idx], ...updated };
                break;
            }
        }
        closeCard();
    });
}

// ── Delete card ──
const showDeleteCardModal = ref(false);

function confirmDeleteCard() {
    showDeleteCardModal.value = true;
}

function executeDeleteCard() {
    if (!editingCard.value) return;

    fetch(route('projects.cards.destroy', [props.project.id, editingCard.value.id]), {
        method: 'DELETE',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
    })
    .then(() => {
        const col = columns.value.find(c => c.id === cardColumnId.value);
        if (col) col.cards = col.cards.filter(c => c.id !== editingCard.value.id);
        showDeleteCardModal.value = false;
        closeCard();
    });
}

function cancelDeleteCard() {
    showDeleteCardModal.value = false;
}

// ── Auto-resize description textarea ──
function autoResizeTextarea() {
    const el = descriptionRef.value;
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = el.scrollHeight + 'px';
}

// ── Move card to column (from detail panel) ──
const moveToColumnId = ref(null);

function moveCardToColumn() {
    if (!editingCard.value || !moveToColumnId.value || moveToColumnId.value === cardColumnId.value) return;

    const targetColId = moveToColumnId.value;
    const card = editingCard.value;

    // Remove from source
    const fromCol = columns.value.find(c => c.id === cardColumnId.value);
    if (fromCol) fromCol.cards = fromCol.cards.filter(c => c.id !== card.id);

    // Add to target
    const toCol = columns.value.find(c => c.id === targetColId);
    if (toCol) {
        card.project_column_id = targetColId;
        toCol.cards.push(card);
    }

    cardColumnId.value = targetColId;

    // Update server
    fetch(route('projects.cards.move', [props.project.id, card.id]), {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
        body: JSON.stringify({ column_id: targetColId, position: (toCol?.cards.length || 1) - 1 }),
    }    );
}

// ── Drag & Drop ──
const draggedCard = ref(null);
const dragOverCol = ref(null);

function onDragStart(e, card, colId) {
    draggedCard.value = { card, fromColId: colId };
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', card.id);
    setTimeout(() => { e.target.classList.add('opacity-30'); }, 0);
}

function onDragEnd(e) {
    e.target.classList.remove('opacity-30');
    draggedCard.value = null;
    dragOverCol.value = null;
}

function onDragOver(e, colId) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
    dragOverCol.value = colId;
}

function onDragLeave() {
    dragOverCol.value = null;
}

function onDrop(e, targetColId) {
    e.preventDefault();
    dragOverCol.value = null;
    if (!draggedCard.value) return;

    const { card, fromColId } = draggedCard.value;

    // Remove from source column
    const fromCol = columns.value.find(c => c.id === fromColId);
    if (!fromCol) return;
    fromCol.cards = fromCol.cards.filter(c => c.id !== card.id);

    // Add to target column
    const toCol = columns.value.find(c => c.id === targetColId);
    if (!toCol) return;
    card.project_column_id = targetColId;
    toCol.cards.push(card);

    // Update server
    fetch(route('projects.cards.move', [props.project.id, card.id]), {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
        body: JSON.stringify({ column_id: targetColId, position: toCol.cards.length - 1 }),
    });
}


</script>

<template>
    <Head :title="project.name" />
    <AuthenticatedLayout>
        <!-- Full-screen Trello-like wrapper -->
        <div class="fixed inset-0 flex flex-col bg-gray-100 lg:left-60">
            <!-- Board Header -->
            <div class="flex shrink-0 items-center justify-between border-b border-gray-200 bg-white px-4 py-3 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <Link :href="route('projects.index')"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-gray-500 no-underline transition-all hover:bg-gray-100 hover:text-gray-900">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
                    </Link>
                    <div class="flex items-center gap-2">
                        <h1 class="truncate text-lg font-bold tracking-tight text-gray-900 sm:text-xl">{{ project.name }}</h1>
                        <span class="inline-flex shrink-0 items-center rounded-md px-2 py-0.5 text-[11px] font-semibold"
                            :class="project.status === 'active' ? 'bg-emerald-100 text-emerald-700' :
                                project.status === 'completed' ? 'bg-blue-100 text-blue-700' :
                                'bg-gray-100 text-gray-600'">
                            {{ project.status === 'active' ? 'Active' : project.status === 'completed' ? 'Completed' : 'Archived' }}
                        </span>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <button @click="openEdit"
                        class="inline-flex cursor-pointer items-center justify-center rounded-lg p-2 text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                        title="Edit project">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                    </button>
                    <button @click="confirmDelete"
                        class="inline-flex cursor-pointer items-center justify-center rounded-lg p-2 text-gray-500 transition-all hover:bg-red-50 hover:text-red-500"
                        title="Delete project">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                    </button>
                </div>
            </div>

            <!-- Kanban Board -->
            <div class="flex-1 overflow-x-auto">
                <div class="flex h-full items-start gap-4 px-6 py-5">
                <div
                    v-for="col in columns"
                    :key="col.id"
                    class="group flex w-72 shrink-0 flex-col rounded-xl border border-accent/15 bg-accent/[0.04] max-h-[calc(100vh-180px)]"
                    @dragover="onDragOver($event, col.id)"
                    @dragleave="onDragLeave"
                    @drop="onDrop($event, col.id)"
                >
                    <!-- Column Header -->
                    <div class="flex items-center justify-between px-4 pt-3 pb-2">
                        <div class="flex min-w-0 items-center gap-2">
                            <div v-if="editingColumn === col.id">
                                <input
                                    :data-col-edit="col.id"
                                    v-model="editColumnName"
                                    type="text"
                                    @keydown.enter="saveColumnName(col.id, col.name)"
                                    @keydown.escape="cancelEditColumn"
                                    @blur="saveColumnName(col.id, col.name)"
                                    class="w-36 rounded border border-gray-300 bg-white px-2 py-0.5 text-sm font-semibold text-gray-900 outline-none"
                                />
                            </div>
                            <h3 v-else @click="startEditColumn(col)" class="cursor-pointer truncate text-sm font-bold text-gray-700 hover:text-gray-900">
                                {{ col.name }}
                            </h3>
                            <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-gray-300/60 px-1.5 text-[11px] font-semibold text-gray-600">{{ col.cards?.length || 0 }}</span>
                        </div>
                        <button @click="confirmDeleteColumn(col.id)"
                            class="inline-flex h-6 w-6 cursor-pointer items-center justify-center rounded text-gray-400 opacity-0 transition-all hover:bg-gray-300 hover:text-gray-600 group-hover:opacity-100"
                            :class="{ 'opacity-100': columns.length > 1 }"
                            title="Delete column">
                            <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                        </button>
                    </div>

                    <!-- Cards -->
                    <div class="flex flex-col gap-2 px-3 pb-2 overflow-y-auto" style="max-height: calc(100vh - 260px);">
                        <div
                            v-for="card in col.cards"
                            :key="card.id"
                            :draggable="true"
                            @dragstart="onDragStart($event, card, col.id)"
                            @dragend="onDragEnd"
                            @click="openCard(card, col.id)"
                            class="group/card relative cursor-pointer rounded-lg bg-white pr-9 shadow-sm ring-1 ring-gray-200/60 transition-all hover:ring-gray-300 hover:shadow-md active:cursor-grabbing"
                        >
                            <div class="px-3 py-2.5" @click="openCard(card, col.id)">
                                <p class="text-sm font-medium leading-snug text-gray-800">{{ card.title }}</p>
                                <p v-if="card.description" class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-400">{{ card.description }}</p>
                            </div>
                            <button @click.stop="confirmQuickDelete(card, col.id)"
                                class="absolute right-1.5 top-1/2 -translate-y-1/2 inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md text-gray-400 opacity-0 transition-all hover:bg-red-50 hover:text-red-500 group-hover/card:opacity-100">
                                <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                            </button>
                        </div>

                        <!-- Drop indicator -->
                        <div v-if="dragOverCol === col.id && draggedCard?.fromColId !== col.id"
                            class="flex items-center justify-center rounded-lg border-2 border-dashed border-accent/40 bg-accent/5 py-6">
                            <span class="text-xs font-semibold text-accent/60">Drop here</span>
                        </div>

                        <!-- Add card input -->
                        <div v-if="addingToColumn === col.id" class="mt-1">
                            <div class="rounded-lg border border-gray-200 bg-white px-3 py-2">
                                <input
                                    :data-card-input="col.id"
                                    v-model="newCardTitle"
                                    type="text"
                                    placeholder="Enter card title..."
                                    @keydown.enter="addCard(col.id)"
                                    @keydown.escape="addingToColumn = null"
                                    @blur="addCard(col.id)"
                                    class="w-full border-0 bg-transparent p-0 text-sm text-gray-900 outline-none focus:ring-0 placeholder:text-gray-400"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Add Card Button -->
                    <div class="px-3 pb-3">
                        <button v-if="addingToColumn !== col.id" @click="startAddCard(col.id)"
                            class="flex w-full cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-gray-500 transition-all hover:bg-gray-200/80 hover:text-gray-700">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                            Add Card
                        </button>
                    </div>
                </div>

                <!-- Add Column -->
                <div class="flex w-72 shrink-0 flex-col">
                    <div v-if="showAddColumn" class="rounded-xl bg-gray-200/70 p-3">
                        <input v-model="newColumnName" type="text" placeholder="Enter column name..."
                            @keydown.enter="addColumn"
                            @keydown.escape="showAddColumn = false"
                            @blur="addColumn"
                            ref="newColInputRef"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 outline-none transition-all focus:border-accent focus:ring-2 focus:ring-accent/20 placeholder:text-gray-400"
                        />
                        <div class="mt-2 flex items-center gap-2">
                            <button @click="addColumn"
                                class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold text-white transition-all hover:bg-accent-light">
                                Add Column
                            </button>
                            <button @click="showAddColumn = false"
                                class="cursor-pointer text-xs font-semibold text-gray-500 hover:text-gray-900">
                                Cancel
                            </button>
                        </div>
                    </div>
                    <button v-else @click="showAddColumn = true"
                        class="flex w-full cursor-pointer items-center gap-2 rounded-xl border-2 border-dashed border-gray-300 px-4 py-3 text-sm font-semibold text-gray-500 transition-all hover:border-accent/40 hover:bg-accent/5 hover:text-accent">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                        Add Column
                    </button>
                </div>
            </div>
        </div>
        </div>

        <!-- Edit Project Modal Overlay -->
        <div v-if="showEditModal" class="fixed inset-0 z-40 bg-black/40" @click="closeEdit"></div>

        <!-- Edit Project Modal -->
        <div v-if="showEditModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-accent/10 text-accent">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Edit Project</h3>
                <form @submit.prevent="updateProject" class="mt-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Name</label>
                        <input v-model="editForm.name" type="text" required
                            class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition-all focus:border-accent focus:ring-3 focus:ring-accent/20" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Description</label>
                        <textarea v-model="editForm.description" rows="3"
                            class="mt-1 w-full resize-y rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition-all focus:border-accent focus:ring-3 focus:ring-accent/20"
                            placeholder="Add a description..."></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Status</label>
                        <select v-model="editForm.status"
                            class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition-all focus:border-accent focus:ring-3 focus:ring-accent/20">
                            <option value="active">Active</option>
                            <option value="completed">Completed</option>
                            <option value="archived">Archived</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" :disabled="editForm.processing"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-5 py-2.5 text-sm font-semibold text-white transition-all hover:bg-accent-light disabled:opacity-50">
                            {{ editForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                        <button @click="closeEdit" type="button"
                            class="cursor-pointer text-sm font-semibold text-gray-500 hover:text-gray-900">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Delete Project Modal Overlay -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-40 bg-black/40" @click="cancelDelete"></div>

        <!-- Delete Project Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Delete Project</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Are you sure you want to delete "<strong>{{ project.name }}</strong>" and all its columns and cards? This action cannot be undone.
                </p>
                <div class="mt-6 flex items-center gap-2">
                    <button @click="executeDelete" :disabled="deleteForm.processing"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-semibold text-white transition-all hover:bg-red-600 disabled:opacity-50">
                        {{ deleteForm.processing ? 'Deleting...' : 'Delete' }}
                    </button>
                    <button @click="cancelDelete"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900">
                        Cancel
                    </button>
                </div>
            </div>
        </div>

        <!-- Delete Column Modal Overlay -->
        <div v-if="showDeleteColumnModal" class="fixed inset-0 z-40 bg-black/40" @click="cancelDeleteColumn"></div>

        <!-- Delete Column Modal -->
        <div v-if="showDeleteColumnModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Delete Column</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Are you sure you want to delete this column and all its cards? This action cannot be undone.
                </p>
                <div class="mt-6 flex items-center gap-2">
                    <button @click="executeDeleteColumn"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-semibold text-white transition-all hover:bg-red-600">
                        Delete
                    </button>
                    <button @click="cancelDeleteColumn"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900">
                        Cancel
                    </button>
                </div>
            </div>
        </div>

        <!-- Card Detail Modal Overlay -->
        <div v-if="showCardModal" class="fixed inset-0 z-40 bg-black/40" @click="closeCard"></div>

        <!-- Card Detail Panel (Trello-style right side) -->
        <div v-if="showCardModal"
            class="fixed inset-0 z-50 translate-x-0 border-l border-gray-200 bg-white transition-transform duration-300 lg:left-60"
        >
            <div class="flex h-full flex-col lg:flex-row">
                <!-- Left: Content Area -->
                <div class="flex flex-1 flex-col min-w-0 overflow-y-auto">
                    <!-- Panel Header -->
                    <div class="flex shrink-0 items-center justify-between border-b border-gray-100 px-4 py-3 sm:px-6">
                        <div class="flex items-center gap-2 text-sm text-gray-500">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zm-1 7V3.5L18.5 9H13zM6 20V4h5v7h7v9H6z"/></svg>
                            Card
                        </div>
                        <button @click="closeCard"
                            class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-gray-400 transition-all hover:bg-gray-100 hover:text-gray-700">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
                        </button>
                    </div>

                    <!-- Card Content -->
                    <div class="flex-1 px-4 py-4 sm:px-6 sm:py-5">
                        <!-- Title -->
                        <div class="mb-5">
                            <label class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                Title
                            </label>
                            <input v-model="cardTitle" type="text"
                                class="w-full border-0 bg-transparent px-0 py-1.5 text-lg font-bold tracking-tight text-gray-900 outline-none transition-all placeholder:text-gray-300 focus:ring-0"
                                placeholder="Card title"
                            />
                        </div>

                        <!-- Description -->
                        <div>
                            <label class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500">
                                <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M14 2H6c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V8l-6-6zM6 20V4h5v7h7v9H6z"/></svg>
                                Description
                            </label>
                            <textarea
                                ref="descriptionRef"
                                v-model="cardDescription"
                                @input="autoResizeTextarea"
                                class="w-full resize-none border-0 bg-transparent px-0 py-1.5 text-sm leading-relaxed text-gray-700 outline-none transition-all placeholder:text-gray-300 focus:ring-0 overflow-y-auto"
                                style="min-height: 80px; max-height: calc(100vh - 280px);"
                                placeholder="Add a more detailed description..."
                            ></textarea>

                            <!-- Action buttons -->
                            <div class="mt-4 flex items-center gap-2">
                                <button @click="saveCard"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold leading-none text-white transition-all hover:bg-accent-light">
                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                                    Save
                                </button>
                                <button @click="closeCard"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold leading-none text-gray-600 transition-all hover:bg-gray-50 hover:text-gray-900">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Menu Sidebar -->
                <div class="w-full shrink-0 border-t border-gray-200 bg-gray-50 p-4 flex flex-col gap-3 overflow-y-auto lg:w-64 lg:border-l lg:border-t-0 lg:p-5 lg:gap-4">
                    <!-- Current Column -->
                    <div>
                        <label class="mb-1.5 flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                            <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                            Status
                        </label>
                        <div class="flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700">
                            <div class="h-2.5 w-2.5 rounded-full bg-blue-500"></div>
                            {{ columns.find(c => c.id === cardColumnId)?.name || 'Unknown' }}
                        </div>
                    </div>

                    <!-- Move to Column -->
                    <div>
                        <label class="mb-1.5 flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500">
                            <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M9 3L5 6.99h3V14h2V6.99h3L9 3zm7 14.01V10h-2v7.01h-3L15 21l4-3.99h-3z"/></svg>
                            Move to Column
                        </label>
                        <div class="flex flex-col gap-2">
                            <select v-model="moveToColumnId"
                                class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-xs font-medium text-gray-700 outline-none transition-all focus:border-accent focus:ring-2 focus:ring-accent/20">
                                <option disabled value="">Select column...</option>
                                <option v-for="col in columns" :key="col.id" :value="col.id">
                                    {{ col.name }}
                                </option>
                            </select>
                            <button v-if="moveToColumnId && moveToColumnId !== cardColumnId" @click="moveCardToColumn"
                                class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-accent px-3 py-2 text-xs font-semibold text-white transition-all hover:bg-accent-light">
                                Move Here
                            </button>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div class="border-t border-gray-200"></div>

                    <!-- Delete -->
                    <button @click="confirmDeleteCard"
                        class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2.5 text-xs font-semibold text-red-600 transition-all hover:bg-red-50 hover:border-red-300">
                        <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                        Delete Card
                    </button>
                </div>
            </div>
        </div>

        <!-- Delete Card Modal Overlay -->
        <div v-if="showDeleteCardModal" class="fixed inset-0 z-40 bg-black/40" @click="cancelDeleteCard"></div>

        <!-- Delete Card Modal -->
        <div v-if="showDeleteCardModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Delete Card</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Are you sure you want to delete "<strong>{{ cardTitle }}</strong>"? This action cannot be undone.
                </p>
                <div class="mt-6 flex items-center gap-2">
                    <button @click="executeDeleteCard"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-semibold text-white transition-all hover:bg-red-600">
                        Delete
                    </button>
                    <button @click="cancelDeleteCard"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900">
                        Cancel
                    </button>
                </div>
            </div>
        </div>

        <!-- Quick Delete Card Modal Overlay -->
        <div v-if="showQuickDeleteModal" class="fixed inset-0 z-40 bg-black/40" @click="cancelQuickDelete"></div>

        <!-- Quick Delete Card Modal -->
        <div v-if="showQuickDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-red-600">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Delete Card</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Are you sure you want to delete "<strong>{{ quickDeleteTarget?.card?.title || 'this card' }}</strong>"? This action cannot be undone.
                </p>
                <div class="mt-6 flex items-center gap-2">
                    <button @click="executeQuickDelete"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-semibold text-white transition-all hover:bg-red-600">
                        Delete
                    </button>
                    <button @click="cancelQuickDelete"
                        class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

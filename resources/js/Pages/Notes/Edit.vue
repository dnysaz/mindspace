<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BackButton from '@/Components/BackButton.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import axios from 'axios';
import { jsPDF } from 'jspdf';
import { ref, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({ note: Object });

const DRAFT_KEY = `note_draft_${props.note.id}`;

const form = useForm({
    title: props.note.title,
    content: props.note.content || '',
});

const originalData = {
    title: props.note.title,
    content: props.note.content || '',
};

const showUnsavedModal = ref(false);
const pendingNavigation = ref(null);
const hasUnsavedChanges = ref(false);
const saving = ref(false);
const showShareModal = ref(false);
const shareUrl = ref('');
const shareCopied = ref(false);

// Detect unsaved changes
watch(
    () => [form.title, form.content],
    ([newTitle, newContent]) => {
        const changed = newTitle !== originalData.title || newContent !== originalData.content;
        hasUnsavedChanges.value = changed;
    },
    { immediate: true },
);

// Auto-save draft to localStorage (debounced 500ms)
let saveTimer = null;
watch(
    () => [form.title, form.content],
    () => {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(() => {
            localStorage.setItem(
                DRAFT_KEY,
                JSON.stringify({
                    title: form.title,
                    content: form.content,
                }),
            );
        }, 500);
    },
    { deep: true },
);

// Restore draft from localStorage on mount
onMounted(() => {
    const draft = localStorage.getItem(DRAFT_KEY);
    if (draft) {
        try {
            const parsed = JSON.parse(draft);
            const hasRealChanges =
                parsed.title !== originalData.title || parsed.content !== originalData.content;
            if (hasRealChanges) {
                form.title = parsed.title;
                form.content = parsed.content;
            }
        } catch (e) {
            // Ignore parse errors
        }
    }

    window.addEventListener('beforeunload', handleBeforeUnload);
});

onUnmounted(() => {
    clearTimeout(saveTimer);
    window.removeEventListener('beforeunload', handleBeforeUnload);
});

// Prevent accidental browser refresh/close
function handleBeforeUnload(e) {
    if (hasUnsavedChanges.value) {
        e.preventDefault();
        e.returnValue = '';
    }
}

// Intercept navigation — show modal if unsaved changes exist
function navigateTo(href) {
    if (hasUnsavedChanges.value) {
        pendingNavigation.value = () => router.visit(href);
        showUnsavedModal.value = true;
    } else {
        router.visit(href);
    }
}

function discardAndNavigate() {
    localStorage.removeItem(DRAFT_KEY);
    if (pendingNavigation.value) {
        pendingNavigation.value();
    }
    showUnsavedModal.value = false;
    pendingNavigation.value = null;
}

function saveAndNavigate() {
    saving.value = true;
    form.put(route('notes.update', props.note.id), {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            localStorage.removeItem(DRAFT_KEY);
            originalData.title = form.title;
            originalData.content = form.content;
            hasUnsavedChanges.value = false;
            if (pendingNavigation.value) {
                pendingNavigation.value();
            }
            showUnsavedModal.value = false;
            pendingNavigation.value = null;
        },
        onFinish: () => {
            saving.value = false;
        },
    });
}

function cancelNavigation() {
    showUnsavedModal.value = false;
    pendingNavigation.value = null;
}

// ── Share ──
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

function openShare() {
    if (props.note.share_token) {
        shareUrl.value = route('shared.note', props.note.share_token);
        showShareModal.value = true;
    } else {
        axios.post(route('notes.share', props.note.id))
            .then((res) => {
                shareUrl.value = res.data.url;
                props.note.share_token = res.data.token;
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

function saveAsTxt() {
    const content = form.content || '';
    const blob = new Blob([content], { type: 'text/plain' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = (form.title || 'note') + '.txt';
    a.click();
    URL.revokeObjectURL(url);
}

function saveAsPdf() {
    const doc = new jsPDF({ unit: 'pt', format: 'a4' });
    const pageW = doc.internal.pageSize.getWidth();
    const margin = 60;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(20);
    doc.text(form.title || 'Note', pageW / 2, margin, { align: 'center' });

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(11);

    const text = form.content || '';
    const lines = doc.splitTextToSize(text, pageW - margin * 2);
    doc.text(lines, margin, margin + 50);

    window.open(doc.output('bloburl'), '_blank');
}

function printNote() {
    window.print();
}

// Also clear draft on normal form submit (Update button)
function submitForm() {
    form.put(route('notes.update', props.note.id), {
        onSuccess: () => {
            localStorage.removeItem(DRAFT_KEY);
            originalData.title = form.title;
            originalData.content = form.content;
            hasUnsavedChanges.value = false;
        },
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="'Edit: ' + note.title" />
    <AuthenticatedLayout>
        <div class="flex flex-col" style="min-height: calc(100vh - 65px);">
            <!-- Top bar with back button and save button moved to right -->
            <div class="sticky top-0 z-10 flex items-center justify-between bg-gray-100 px-1 py-4 sm:py-6">
                <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                    <BackButton @click="navigateTo(route('notes.index'))" />
                    <h1 class="truncate text-lg font-bold tracking-tight text-gray-900 sm:text-xl">Note</h1>
                    <span v-if="hasUnsavedChanges" class="hidden shrink-0 sm:inline-flex items-center rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Unsaved</span>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button
                        type="button"
                        @click="navigateTo(route('notes.index'))"
                        class="hidden cursor-pointer items-center gap-1.5 rounded-lg bg-transparent px-3 py-1.5 text-xs font-semibold leading-none text-gray-500 no-underline transition-all hover:bg-gray-200 hover:text-gray-900 sm:inline-flex"
                    >
                        Cancel
                    </button>
                    <div ref="menuRef" class="relative">
                        <button
                            type="button"
                            @click="toggleMenu"
                            class="inline-flex cursor-pointer items-center justify-center rounded-lg p-2 text-gray-500 transition-all hover:bg-gray-200 hover:text-gray-900"
                        >
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>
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
                        type="submit"
                        form="note-form"
                        :disabled="form.processing"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light disabled:opacity-50"
                    >
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                        Save
                    </button>
                </div>
            </div>

            <form id="note-form" @submit.prevent="submitForm" class="flex flex-1 flex-col">
                <div class="flex-1 overflow-y-auto">
                    <div
                        class="mx-auto w-full max-w-4xl bg-white px-4 py-6 sm:px-8 md:px-16 md:py-12"
                        style="min-height: calc(100vh - 65px + 300px);"
                    >
                        <input
                            v-model="form.title"
                            type="text"
                            required
                            class="mb-6 w-full border-none bg-transparent p-0 text-2xl font-bold tracking-tight text-gray-900 outline-hidden focus:outline-hidden focus:ring-0 placeholder:text-gray-300"
                            placeholder="Note title"
                        />
                        <div v-if="form.errors.title" class="mb-2 text-sm text-red-500">
                            {{ form.errors.title }}
                        </div>
                        <textarea
                            v-model="form.content"
                            class="w-full resize-none border-none bg-transparent p-0 text-base leading-relaxed text-gray-900 outline-hidden focus:outline-hidden focus:ring-0 placeholder:text-gray-300"
                            placeholder="Start writing..."
                            style="min-height: calc(100vh - 65px + 150px);"
                        ></textarea>
                    </div>
                </div>
            </form>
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
            <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Share Note</h3>
            <p class="mt-1 text-sm text-gray-500">Anyone with this link can copy this note to their own account.</p>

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

    <!-- Overlay -->
    <div v-if="showUnsavedModal" class="fixed inset-0 z-40 bg-black/40" @click="cancelNavigation"></div>

    <!-- Unsaved Changes Modal -->
    <div v-if="showUnsavedModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                </svg>
            </div>
            <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Unsaved Changes</h3>
            <p class="mt-1 text-sm text-gray-500">
                You have unsaved changes. What would you like to do?
            </p>
            <div class="mt-6 flex flex-col gap-2">
                <button
                    @click="saveAndNavigate"
                    :disabled="saving"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-white transition-all hover:bg-accent-light disabled:opacity-50"
                >
                    <svg v-if="saving" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                    {{ saving ? 'Saving...' : 'Save & Leave' }}
                </button>
                <button
                    @click="discardAndNavigate"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition-all hover:bg-gray-50"
                >
                    Discard & Leave
                </button>
                <button
                    @click="cancelNavigation"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>
</template>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    #note-form, #note-form * {
        visibility: visible;
    }
    #note-form {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 40px;
        background: white;
    }
    #note-form input,
    #note-form textarea {
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
    }
    #note-form textarea {
        overflow: visible !important;
        min-height: auto !important;
        height: auto !important;
    }
}
</style>

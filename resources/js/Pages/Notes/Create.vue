<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BackButton from '@/Components/BackButton.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    folderId: String,
});

const DRAFT_KEY = 'note_draft_content';
const content = ref('');
const saving = ref(false);
const hasUnsavedChanges = ref(false);
const showUnsavedModal = ref(false);
const showSaveModal = ref(false);
const pendingNavigation = ref(null);

const formData = { title: '', content: '' };
if (props.folderId) {
    formData.folder_id = props.folderId;
}
const form = useForm(formData);

let saveTimer = null;

function generateAutoTitle() {
    const now = new Date();
    const months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    return `Untitled - ${months[now.getMonth()]} ${now.getDate()}, ${now.getFullYear()}`;
}

watch(content, (val) => {
    hasUnsavedChanges.value = val.trim().length > 0;
    clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
        localStorage.setItem(DRAFT_KEY, val);
    }, 500);
});

onMounted(() => {
    const saved = localStorage.getItem(DRAFT_KEY) || '';
    content.value = saved;
    hasUnsavedChanges.value = saved.trim().length > 0;

    window.addEventListener('beforeunload', handleBeforeUnload);
});

onUnmounted(() => {
    clearTimeout(saveTimer);
    window.removeEventListener('beforeunload', handleBeforeUnload);
});

function handleBeforeUnload(e) {
    if (hasUnsavedChanges.value) {
        e.preventDefault();
        e.returnValue = '';
    }
}

// Button: Save → show title modal
function openSaveModal() {
    if (!content.value.trim()) return;
    form.content = content.value;
    form.title = '';
    showSaveModal.value = true;
}

function submitNote() {
    if (!form.title.trim()) {
        form.title = generateAutoTitle();
    }

    saving.value = true;
    form.post(route('notes.store'), {
        onSuccess: () => {
            localStorage.removeItem(DRAFT_KEY);
            content.value = '';
            hasUnsavedChanges.value = false;
        },
        onFinish: () => {
            saving.value = false;
            showSaveModal.value = false;
        },
        preserveScroll: true,
    });
}

function closeSaveModal() {
    showSaveModal.value = false;
}

// Back button / navigation guard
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
    content.value = '';
    hasUnsavedChanges.value = false;
    if (pendingNavigation.value) {
        pendingNavigation.value();
    }
    showUnsavedModal.value = false;
    pendingNavigation.value = null;
}

function saveAndNavigate() {
    saving.value = true;
    form.content = content.value;
    if (!form.title.trim()) {
        form.title = generateAutoTitle();
    }
    form.post(route('notes.store'), {
        onSuccess: () => {
            localStorage.removeItem(DRAFT_KEY);
            content.value = '';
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
        preserveScroll: true,
    });
}

function cancelNavigation() {
    showUnsavedModal.value = false;
    pendingNavigation.value = null;
}
</script>

<template>
    <Head title="Create Note" />
    <AuthenticatedLayout>
        <div class="flex flex-col" style="min-height: calc(100vh - 65px);">
            <div class="sticky top-0 z-10 flex items-center justify-between bg-gray-100 px-1 py-4 sm:py-6">
                <BackButton @click="navigateTo(route('notes.index'))" />
                <div class="flex items-center gap-2">
                    <span v-if="hasUnsavedChanges" class="inline-flex items-center rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Unsaved</span>
                    <button @click="openSaveModal" :disabled="!content.trim()" class="rounded-lg bg-accent px-4 py-2 text-sm font-semibold text-white disabled:opacity-30 sm:px-5">Save</button>
                </div>
            </div>
            <div class="flex-1 overflow-y-auto">
                <div class="mx-auto w-full max-w-5xl bg-white px-4 py-6 sm:px-8 md:px-16 md:py-12" style="min-height: calc(100vh - 65px + 300px);">
                    <textarea
                        v-model="content"
                        placeholder="Start writing..."
                        class="w-full resize-none border-none bg-transparent p-0 text-base leading-relaxed text-gray-900 outline-hidden focus:outline-hidden focus:ring-0 placeholder:text-gray-300"
                        style="min-height: calc(100vh - 65px + 150px);"
                    ></textarea>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Save Title Modal Overlay -->
    <div v-if="showSaveModal" class="fixed inset-0 z-40 bg-black/40" @click="closeSaveModal"></div>

    <!-- Save Title Modal -->
    <div v-if="showSaveModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6">
            <h3 class="mb-1 text-lg font-bold tracking-tight text-gray-900">Save Note</h3>
            <p class="mb-5 text-sm text-gray-500">Give your note a title or skip to use auto-title.</p>

            <form @submit.prevent="submitNote" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Title <span class="font-normal normal-case text-gray-400">(optional)</span></label>
                    <input
                        v-model="form.title"
                        type="text"
                        placeholder="Untitled - June 3, 2026"
                        class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-hidden focus:outline-hidden focus:ring-0 transition-all"
                    />
                </div>

                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" :disabled="saving" class="rounded-lg bg-accent px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-50">
                        {{ saving ? 'Saving...' : 'Save Note' }}
                    </button>
                    <button type="button" @click="closeSaveModal" class="text-sm font-semibold text-gray-500 hover:text-gray-900">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Unsaved Changes Modal Overlay -->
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

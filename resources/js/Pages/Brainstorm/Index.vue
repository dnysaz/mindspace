<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, onMounted } from 'vue';

const props = defineProps({ sessions: Array });

// ── Personality settings ──
const showPersonalityModal = ref(false);
const personalityInput = ref(localStorage.getItem('brainstorm_personality') || '');
const hasCustomPersonality = ref(!!localStorage.getItem('brainstorm_personality'));

function openPersonalityModal() {
    personalityInput.value = localStorage.getItem('brainstorm_personality') || '';
    showPersonalityModal.value = true;
}

function savePersonality() {
    if (personalityInput.value.trim()) {
        localStorage.setItem('brainstorm_personality', personalityInput.value.trim());
        hasCustomPersonality.value = true;
    } else {
        localStorage.removeItem('brainstorm_personality');
        hasCustomPersonality.value = false;
    }
    showPersonalityModal.value = false;
}

function removePersonality() {
    personalityInput.value = '';
    hasCustomPersonality.value = true; // Keep the button visible so they can confirm removal
}

// ── Delete confirmation ──
const showDeleteModal = ref(false);
const deleteTarget = ref(null);

function confirmDelete(session) {
    deleteTarget.value = session;
    showDeleteModal.value = true;
}

function cleanupAndDelete() {
    if (!deleteTarget.value) return;
    // Bersihkan localStorage untuk session ini sebelum navigasi
    localStorage.removeItem(`brainstorm_messages_${deleteTarget.value.uuid}`);
}

// ── Create new session ──
// ── Sticky note colors (sama kayak /notes) ──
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

const sessionsWithStyle = computed(() =>
    props.sessions.map((s, i) => ({
        ...s,
        colorClass: noteColors[i % noteColors.length],
        pinColor: pinColors[i % pinColors.length],
    })),
);

const creating = ref(false);

function startBrainstorm() {
    // Bersihkan semua localStorage lama dari session sebelumnya
    Object.keys(localStorage)
        .filter(k => k.startsWith('brainstorm_messages_'))
        .forEach(k => localStorage.removeItem(k));
    creating.value = true;
    router.post(route('brainstorm.new'));
}

// ── Sync sessions to localStorage ──
onMounted(() => {
    localStorage.setItem('brainstorm_sessions', JSON.stringify(props.sessions));
});

// ── Date formatting ──
function formatDate(dateStr) {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    const now = new Date();
    const diff = now - d;
    const mins = Math.floor(diff / 60000);
    const hours = Math.floor(diff / 3600000);
    const days = Math.floor(diff / 86400000);

    if (mins < 1) return 'Just now';
    if (mins < 60) return `${mins}m ago`;
    if (hours < 24) return `${hours}h ago`;
    if (days < 7) return `${days}d ago`;

    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = String(d.getFullYear()).slice(-2);
    return `${day}/${month}/${year}`;
}

function getPreview(session) {
    const msgs = session.messages || [];
    if (msgs.length > 0) {
        const first = msgs.find(m => m.role === 'user');
        return first ? first.content : session.title;
    }
    return session.prompt || session.title;
}
</script>

<template>
    <Head title="Brainstorm" />
    <AuthenticatedLayout>
        <div class="flex flex-col lg:h-[calc(100vh-65px)]">
            <!-- Header -->
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-b border-gray-200/50 bg-gray-100/80 px-4 py-3 backdrop-blur-sm sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-accent text-white">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M13 2L3 14h9v8l10-12h-9V2z"/></svg>
                    </div>
                    <h1 class="text-base font-bold tracking-tight text-gray-900">Brainstorm</h1>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        @click="openPersonalityModal"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold leading-none text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                    >
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor"><path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58a.49.49 0 00.12-.61l-1.92-3.32a.49.49 0 00-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54a.484.484 0 00-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96a.49.49 0 00-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.07.62-.07.94s.02.64.07.94l-2.03 1.58a.49.49 0 00-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6A3.6 3.6 0 1115.6 12 3.611 3.611 0 0112 15.6z"/></svg>
                        Personality
                    </button>
                </div>
            </div>

            <!-- Content Area -->
            <div class="flex-1 overflow-y-auto">
                <div class="px-4 py-6 lg:min-h-0">
                    <!-- Empty State: No sessions -->
                    <div v-if="!sessions.length" class="flex flex-col items-center justify-center py-10 text-center" style="padding-top: calc(50vh - 200px)">
                        <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-accent/10">
                            <svg viewBox="0 0 24 24" width="36" height="36" fill="currentColor" class="text-accent"><path d="M13 2L3 14h9v8l10-12h-9V2z"/></svg>
                        </div>
                        <h2 class="mb-2 text-2xl font-bold text-gray-900">Ready to brainstorm?</h2>
                        <p class="mb-8 max-w-sm text-sm text-gray-500">Start a new brainstorming session. AI will help you explore ideas, solve problems, and think creatively.</p>
                        <button
                            @click="startBrainstorm"
                            :disabled="creating"
                            class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-accent px-6 py-3 text-sm font-bold leading-none text-white transition-all hover:bg-accent-light disabled:opacity-50"
                        >
                            <svg v-if="creating" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            <svg v-else viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M13 2L3 14h9v8l10-12h-9V2z"/></svg>
                            {{ creating ? 'Starting...' : 'Start Brainstorm' }}
                        </button>
                    </div>

                    <!-- Has sessions: Show history list -->
                    <div v-else>
                        <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" class="text-gray-400"><path d="M13 2L3 14h9v8l10-12h-9V2z"/></svg>
                                <span class="text-xs font-semibold uppercase tracking-wide text-gray-400">History ({{ sessions.length }})</span>
                            </div>
                            <button
                                @click="startBrainstorm"
                                :disabled="creating"
                                 class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-3 py-1.5 text-xs font-semibold leading-none text-white transition-all hover:bg-accent-light disabled:opacity-50"
                            >
                                <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                                New Session
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                            <div
                                v-for="(session, idx) in sessionsWithStyle"
                                :key="session.uuid"
                                class="group relative"
                                @click.stop
                            >
                                <!-- Delete button -->
                                <button
                                    @click.stop="confirmDelete(session)"
                                    class="absolute -right-1.5 -top-1.5 z-40 cursor-pointer rounded-full bg-white p-1 text-gray-400 transition-all hover:bg-red-50 hover:text-red-500"
                                >
                                    <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                </button>

                                <!-- Push pin -->
                                <div class="absolute -top-1 left-1/2 z-30 -translate-x-1/2 transition-all duration-200 group-hover:opacity-80">
                                    <div class="h-3.5 w-3.5 rounded-full" :class="session.pinColor"></div>
                                    <div class="mx-auto -mt-0.5 h-2 w-[2px] rounded-full bg-gray-400 opacity-40"></div>
                                </div>

                                <!-- Sticky Note Card -->
                                <Link
                                    :href="route('brainstorm.show', session.uuid)"
                                    class="relative flex cursor-pointer flex-col rounded-lg border border-gray-200/60 bg-gradient-to-br p-2.5 pt-5 transition-all duration-200 hover:z-20 hover:border-gray-300/80 aspect-[4/5]"
                                    :class="session.colorClass"
                                >
                                    <!-- Folded corner -->
                                    <div class="absolute right-0 top-0 h-6 w-6 overflow-hidden rounded-bl-lg rounded-tr-lg">
                                        <div class="h-full w-full bg-black/5"></div>
                                    </div>

                                    <h3 class="text-xs font-semibold leading-snug text-gray-800 line-clamp-3">
                                        {{ session.title }}
                                    </h3>

                                    <div class="mt-auto flex flex-col">
                                        <p class="mt-1.5 text-[11px] leading-relaxed text-gray-600 line-clamp-4">
                                            {{ getPreview(session) }}
                                        </p>
                                        <div class="mt-2 flex items-center gap-1 text-[10px] text-gray-400">
                                            <svg viewBox="0 0 24 24" width="9" height="9" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14z"/></svg>
                                            {{ formatDate(session.created_at) }}
                                        </div>
                                    </div>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Delete Confirmation Modal Overlay -->
    <div v-if="showDeleteModal" class="fixed inset-0 z-40 bg-black/40" @click="showDeleteModal = false"></div>

    <!-- Delete Confirmation Modal -->
    <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="w-full max-w-sm rounded-2xl border border-gray-200 bg-white p-6">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 text-red-600">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
            </div>
            <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">Delete Session</h3>
            <p class="mt-1 text-sm text-gray-500">
                Are you sure you want to delete "<strong>{{ deleteTarget?.title }}</strong>"? This action cannot be undone.
            </p>
            <div class="mt-6 flex items-center gap-2">
                <a
                    :href="`/brainstorm/${deleteTarget?.uuid}/delete`"
                    @click="cleanupAndDelete"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-semibold text-white no-underline transition-all hover:bg-red-600"
                >
                    Delete
                </a>
                <button
                    @click="showDeleteModal = false"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>

    <!-- Personality Modal Overlay -->
    <div v-if="showPersonalityModal" class="fixed inset-0 z-40 bg-black/40" @click="showPersonalityModal = false"></div>

    <!-- Personality Modal -->
    <div v-if="showPersonalityModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6">
            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-accent/10 text-accent">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58a.49.49 0 00.12-.61l-1.92-3.32a.49.49 0 00-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54a.484.484 0 00-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96a.49.49 0 00-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.07.62-.07.94s.02.64.07.94l-2.03 1.58a.49.49 0 00-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6A3.6 3.6 0 1115.6 12 3.611 3.611 0 0112 15.6z"/></svg>
            </div>
            <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">AI Personality</h3>
            <p class="mt-1 text-sm text-gray-500">Customize how the AI behaves during brainstorming. Tell it what to do or what to avoid.</p>

            <textarea
                v-model="personalityInput"
                rows="4"
                class="mt-4 w-full resize-none rounded-lg border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 outline-none transition-all focus:border-accent focus:bg-white focus:ring-2 focus:ring-accent/15"
                placeholder="Describe how the AI should behave..."
            ></textarea>

            <div class="mt-2 flex items-center gap-2">                            <button
                                v-if="hasCustomPersonality"
                                @click="removePersonality"
                                class="cursor-pointer text-xs font-medium text-gray-400 hover:text-gray-600"
                            >Remove custom</button>
            </div>

            <div class="mt-6 flex items-center gap-2">
                <button
                    @click="savePersonality"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-accent px-4 py-2.5 text-sm font-semibold text-white transition-all hover:bg-accent-light"
                >
                    Save
                </button>
                <button
                    @click="showPersonalityModal = false"
                    class="inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-transparent px-4 py-2.5 text-sm font-semibold text-gray-500 transition-all hover:bg-gray-100 hover:text-gray-900"
                >
                    Cancel
                </button>
            </div>
        </div>
    </div>
</template>

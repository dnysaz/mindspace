<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';

const showingNav = ref(false);
const sidebarOpen = ref(false);
const logoutForm = useForm({});

const pendingNote = ref(null);
const noteDone = ref(false);
let pollTimer = null;

function openNote(noteId) {
    window.open(`/notes/${noteId}/edit`, '_blank');
}

onMounted(() => {
    const stored = localStorage.getItem('brainstorm_pending_note');
    const noteId = Number(stored);
    if (stored && !isNaN(noteId) && noteId > 0) {
        pendingNote.value = noteId;
        pollTimer = setInterval(async () => {
            try {
                const res = await fetch(`/brainstorm/note-status/${noteId}`, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) {
                    clearInterval(pollTimer);
                    localStorage.removeItem('brainstorm_pending_note');
                    pendingNote.value = null;
                    return;
                }
                const data = await res.json();
                if (data.done) {
                    noteDone.value = true;
                    clearInterval(pollTimer);
                    setTimeout(() => {
                        pendingNote.value = null;
                        noteDone.value = false;
                        localStorage.removeItem('brainstorm_pending_note');
                    }, 4000);
                }
            } catch {
                clearInterval(pollTimer);
                localStorage.removeItem('brainstorm_pending_note');
                pendingNote.value = null;
            }
        }, 3000);
    } else if (stored) {
        // Clean up invalid value
        localStorage.removeItem('brainstorm_pending_note');
    }

    // Close sidebar on Inertia navigation
    document.addEventListener('inertia:navigate', () => {
        sidebarOpen.value = false;
    });

    // Register service worker for PWA
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    }
});

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
});

const navItems = [
    { name: 'Dashboard', href: 'dashboard', icon: 'grid' },
    { name: 'Notes', href: 'notes.index', icon: 'file' },
    { name: 'Projects', href: 'projects.index', icon: 'folder' },
    { name: 'Todos', href: 'todos.index', icon: 'check' },
    { name: 'Brainstorm', href: 'brainstorm.index', icon: 'zap' },
];

function icon(name) {
    const icons = {
        grid: 'M3 3h7v7H3V3zm11 0h7v7h-7V3zM3 14h7v7H3v-7zm11 0h7v7h-7v-7z',
        file: 'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zM6 20V4h7v5h5v11H6z',
        folder: 'M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V6z',
        check: 'M4 4h16v3H4V4zM4 10.5h16v3H4v-3zM4 17h16v3H4v-3z',
        zap: 'M13 2L3 14h9v8l10-12h-9V2z',
    };
    return icons[name] || icons.grid;
}

function currentRoute(href) {
    return route().current(href.replace('index', '*'));
}
</script>

<template>
    <!-- Mobile hamburger button (fixed top-left) -->
    <button
        @click="sidebarOpen = true"
        class="fixed left-3 top-3 z-30 inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-xl border border-gray-200/60 bg-white text-gray-600 shadow-lg shadow-black/5 transition-all hover:bg-gray-50 hover:text-gray-900 lg:hidden"
    >
        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
    </button>

    <!-- Mobile overlay -->
    <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm lg:hidden" @click="sidebarOpen = false"></div>

    <!-- Sidebar -->
    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-60 flex-col bg-sidebar transition-transform duration-300 lg:translate-x-0"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    >
        <!-- Logo & close (mobile) -->
        <div class="flex items-center justify-between px-5 pb-4 pt-5">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent text-sm font-extrabold text-white">MS</div>
                <span class="text-lg font-bold tracking-tight text-white">MindSpace</span>
            </div>
            <button
                @click="sidebarOpen = false"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-white/50 transition-all hover:bg-sidebar-hover hover:text-white lg:hidden"
            >
                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-3 py-2">
            <div class="px-3 pb-1.5 pt-2 text-[10px] font-semibold uppercase tracking-widest text-white/35">Menu</div>
            <Link
                v-for="item in navItems"
                :key="item.href"
                :href="route(item.href)"
                class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13.5px] font-medium text-white/60 transition-all hover:bg-sidebar-hover hover:text-white"
                :class="{ 'bg-sidebar-active text-white': currentRoute(item.href) }"
            >
                <span class="flex h-5 w-5 shrink-0 items-center justify-center" :class="currentRoute(item.href) ? 'opacity-100' : 'opacity-70'">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path :d="icon(item.icon)"/></svg>
                </span>
                {{ item.name }}
            </Link>
        </nav>

        <div class="border-t border-white/10 px-3 py-3">
            <div class="flex cursor-pointer items-center gap-2.5 rounded-lg px-3 py-2 text-sm text-white/60 transition-all hover:bg-sidebar-hover hover:text-white" @click="showingNav = !showingNav">
                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-accent text-[11px] font-bold text-white">{{ $page.props.auth.user.name.charAt(0).toUpperCase() }}</div>
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-medium">{{ $page.props.auth.user.name }}</div>
                    <div class="truncate text-xs opacity-50">{{ $page.props.auth.user.email }}</div>
                </div>
            </div>
            <div v-if="showingNav" class="mt-1 space-y-0.5">
                <Link :href="route('profile.edit')" class="block rounded-lg px-3 py-1.5 text-xs text-white/60 transition-all hover:bg-sidebar-hover hover:text-white">Profile</Link>
                <button @click="logoutForm.post(route('logout'))" class="w-full rounded-lg px-3 py-1.5 text-left text-xs text-white/60 transition-all hover:bg-sidebar-hover hover:text-white">Log out</button>
            </div>
        </div>
    </aside>

    <!-- Main content -->
    <div class="min-h-screen bg-gray-100 lg:pl-60">
        <div class="px-4 pt-14 sm:px-6 lg:px-9 lg:pt-0">
            <main>
                <slot />
            </main>
        </div>
    </div>

    <!-- Global Save Toast -->
    <div v-if="pendingNote" class="pointer-events-none fixed bottom-6 right-6 z-50">
        <div class="pointer-events-auto flex items-center gap-3 rounded-2xl px-5 py-3 text-sm text-white"
            :class="noteDone ? 'bg-green-600' : 'bg-gray-900'"
        >
            <svg v-if="!noteDone" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            <svg v-else viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
            <span>{{ noteDone ? 'Catatan siap!' : 'Menyimpan catatan...' }}</span>
            <button v-if="noteDone" @click="openNote(pendingNote)" class="pointer-events-auto ml-2 cursor-pointer rounded-lg bg-white/20 px-3 py-1 text-xs font-semibold transition-all hover:bg-white/30">Buka</button>
        </div>
    </div>
</template>

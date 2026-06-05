<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ projects: Array });

const showCreateModal = ref(false);
const form = useForm({ name: '', description: '' });

function openCreateModal() {
    form.reset();
    showCreateModal.value = true;
}

function closeCreateModal() {
    showCreateModal.value = false;
    form.reset();
}

function createProject() {
    form.post(route('projects.store'), {
        onSuccess: () => { form.reset(); showCreateModal.value = false; },
    });
}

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

const projectColors = [
    { bg: 'from-emerald-50 to-emerald-100/60', accent: 'text-emerald-600', icon: 'bg-emerald-500' },
    { bg: 'from-violet-50 to-violet-100/60', accent: 'text-violet-600', icon: 'bg-violet-500' },
    { bg: 'from-amber-50 to-amber-100/60', accent: 'text-amber-600', icon: 'bg-amber-500' },
    { bg: 'from-rose-50 to-rose-100/60', accent: 'text-rose-600', icon: 'bg-rose-500' },
    { bg: 'from-cyan-50 to-cyan-100/60', accent: 'text-cyan-600', icon: 'bg-cyan-500' },
    { bg: 'from-orange-50 to-orange-100/60', accent: 'text-orange-600', icon: 'bg-orange-500' },
];

function getColor(idx) {
    return projectColors[idx % projectColors.length];
}

const statusConfig = {
    active: { label: 'Active', class: 'bg-emerald-100 text-emerald-700' },
    completed: { label: 'Completed', class: 'bg-blue-100 text-blue-700' },
    archived: { label: 'Archived', class: 'bg-gray-100 text-gray-600' },
};

function getStatus(s) {
    return statusConfig[s] || statusConfig.active;
}
</script>

<template>
    <Head title="Projects" />
    <AuthenticatedLayout>
        <div class="fixed inset-0 overflow-y-auto bg-gray-100 lg:left-60">
            <div class="px-4 py-7 sm:px-6 lg:px-9">
            <div class="flex items-center justify-between">
                <h1 class="text-2xl font-bold tracking-tight text-gray-900">Projects</h1>
                <button @click="openCreateModal"
                    class="inline-flex w-fit cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    <span class="hidden sm:inline">New Project</span>
                </button>
            </div>

            <div class="py-6 pb-9">
                <div>
                    <h2 class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">All Projects</h2>

                    <div v-if="projects.length" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        <Link v-for="(project, idx) in projects" :key="project.id"
                            :href="route('projects.show', project.id)"
                            class="group relative overflow-hidden rounded-xl border border-gray-200/80 bg-gradient-to-br p-5 transition-all hover:border-gray-300 hover:-translate-y-0.5"
                            :class="getColor(idx).bg"
                        >
                            <!-- Top accent bar -->
                            <div class="absolute left-0 top-0 h-1 w-full" :class="getColor(idx).icon"></div>

                            <div class="flex items-start justify-between">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-white"
                                    :class="getColor(idx).icon">
                                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                                </div>
                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-semibold"
                                    :class="getStatus(project.status).class">
                                    {{ getStatus(project.status).label }}
                                </span>
                            </div>

                            <h3 class="mt-4 text-base font-bold text-gray-900 group-hover:text-accent transition-colors">{{ project.name }}</h3>
                            <p v-if="project.description" class="mt-1.5 text-sm leading-relaxed text-gray-500 line-clamp-2">{{ project.description }}</p>

                            <div class="mt-4 flex items-center gap-4 text-xs text-gray-400">
                                <span class="inline-flex items-center gap-1">
                                    <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14z"/></svg>
                                    {{ formatDate(project.created_at) }}
                                </span>
                            </div>

                            <!-- Arrow indicator -->
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                class="absolute bottom-4 right-4 text-gray-300 transition-all group-hover:text-accent group-hover:translate-x-0.5">
                                <path d="M5 12h14M12 5l7 7-7 7"/>
                            </svg>
                        </Link>
                    </div>

                    <div v-else class="flex flex-col items-center justify-center rounded-xl border border-gray-200 bg-white py-20 text-center">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-accent/10">
                            <svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor" class="text-accent"><path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                        </div>
                        <p class="mb-1 text-base font-medium text-gray-500">No projects yet</p>
                        <p class="mb-6 text-sm text-gray-400">Create your first project to get started</p>
                        <button @click="openCreateModal"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-4 py-2 text-sm font-semibold leading-none text-white no-underline transition-all hover:bg-accent-light">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                            New Project
                        </button>
                    </div>
                </div>
            </div>
            </div>
        </div>

        <!-- Create Project Modal Overlay -->
        <div v-if="showCreateModal" class="fixed inset-0 z-40 bg-black/40" @click="closeCreateModal"></div>

        <!-- Create Project Modal -->
        <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-xl">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-accent/10 text-accent">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold tracking-tight text-gray-900">New Project</h3>
                <form @submit.prevent="createProject" class="mt-5 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Name</label>
                        <input v-model="form.name" type="text" required
                            class="mt-1 w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition-all focus:border-accent focus:ring-3 focus:ring-accent/20"
                            placeholder="My project"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-gray-500">Description</label>
                        <textarea v-model="form.description" rows="3"
                            class="mt-1 w-full resize-y rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 outline-none transition-all focus:border-accent focus:ring-3 focus:ring-accent/20"
                            placeholder="Add a description (optional)"
                        ></textarea>
                    </div>
                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" :disabled="form.processing"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-accent px-5 py-2.5 text-sm font-semibold leading-none text-white transition-all hover:bg-accent-light disabled:opacity-50">
                            {{ form.processing ? 'Creating...' : 'Create Project' }}
                        </button>
                        <button @click="closeCreateModal" type="button"
                            class="cursor-pointer text-sm font-semibold text-gray-500 hover:text-gray-900">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

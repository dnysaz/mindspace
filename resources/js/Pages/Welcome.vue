<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});
</script>

<template>
    <Head title="MindSpace" />
    <div class="min-h-screen bg-white font-sans text-gray-900 antialiased">
        <!-- Nav -->
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
            <span class="text-lg font-bold tracking-tight">MindSpace</span>
            <div v-if="canLogin" class="flex items-center gap-4">
                <Link
                    v-if="$page.props.auth.user"
                    :href="route('dashboard')"
                    class="inline-flex h-9 items-center justify-center rounded-lg bg-gray-900 px-4 text-sm font-medium text-white no-underline transition-colors hover:bg-gray-800"
                >
                    Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="route('login')"
                        class="inline-flex h-9 items-center justify-center rounded-lg px-4 text-sm font-medium text-gray-600 no-underline transition-colors hover:text-gray-900"
                    >
                        Log in
                    </Link>
                    <Link
                        v-if="canRegister"
                        :href="route('register')"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-gray-900 px-4 text-sm font-medium text-white no-underline transition-colors hover:bg-gray-800"
                    >
                        Get started
                    </Link>
                </template>
            </div>
        </nav>

        <!-- Hero -->
        <section class="px-6 pt-24 pb-20">
            <div class="mx-auto max-w-6xl">
                <div class="mx-auto max-w-2xl text-center">
                    <div class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-gray-50 px-4 py-1 text-sm text-gray-600">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                        Now with AI Brainstorm
                    </div>
                    <h1 class="mt-6 text-5xl font-bold leading-[1.1] tracking-tight lg:text-6xl">
                        Your ideas,<br />
                        <span class="text-accent">supercharged.</span>
                    </h1>
                    <p class="mt-4 text-lg leading-relaxed text-gray-500">
                        Notes, AI brainstorming, projects, and todos — all in one place. No more hopping between apps.
                    </p>
                    <div class="mt-8 flex items-center justify-center gap-3">
                        <Link
                            v-if="$page.props.auth.user"
                            :href="route('dashboard')"
                            class="inline-flex h-10 items-center justify-center rounded-lg bg-accent px-5 text-sm font-medium text-white no-underline transition-colors hover:bg-accent-light"
                        >
                            Go to Dashboard
                        </Link>
                        <template v-else>
                            <Link
                                :href="route('register')"
                                class="inline-flex h-10 items-center justify-center rounded-lg bg-accent px-5 text-sm font-medium text-white no-underline transition-colors hover:bg-accent-light"
                            >
                                Get started
                            </Link>
                            <Link
                                :href="route('login')"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-200 bg-white px-5 text-sm font-medium text-gray-700 no-underline transition-colors hover:bg-gray-50"
                            >
                                Sign In
                            </Link>
                        </template>
                    </div>
                </div>

                <!-- Mockup -->
                <div class="relative mx-auto mt-16 max-w-4xl">
                    <div class="overflow-hidden rounded-xl border border-gray-200">
                        <div class="flex items-center gap-1.5 border-b border-gray-100 bg-gray-50 px-4 py-3">
                            <div class="h-3 w-3 rounded-full bg-red-400"></div>
                            <div class="h-3 w-3 rounded-full bg-yellow-400"></div>
                            <div class="h-3 w-3 rounded-full bg-green-400"></div>
                            <div class="ml-3 rounded-md border border-gray-200 bg-white px-3 py-1 text-xs text-gray-500">app.mindspace.app</div>
                        </div>
                        <div class="flex gap-4 bg-white p-5 lg:p-6">
                            <div class="hidden w-1/4 space-y-3 lg:block">
                                <div class="h-4 w-16 rounded bg-gray-100"></div>
                                <div class="space-y-2">
                                    <div class="h-3 rounded bg-gray-100"></div>
                                    <div class="h-3 w-11/12 rounded bg-gray-100"></div>
                                    <div class="h-3 w-4/5 rounded bg-gray-100"></div>
                                </div>
                                <div class="pt-3">
                                    <div class="h-4 w-20 rounded bg-gray-100"></div>
                                    <div class="mt-2 space-y-2">
                                        <div class="h-3 rounded bg-gray-100"></div>
                                        <div class="h-3 w-4/5 rounded bg-gray-100"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-1 space-y-4">
                                <div class="space-y-2">
                                    <div class="h-5 w-44 rounded bg-gray-100"></div>
                                    <div class="h-3 rounded bg-gray-100"></div>
                                    <div class="h-3 w-4/5 rounded bg-gray-100"></div>
                                </div>
                                <div class="flex items-center gap-3 rounded-lg border border-gray-100 bg-gray-50 p-3">
                                    <div class="h-7 w-7 rounded-full bg-accent/10"></div>
                                    <div class="flex-1 space-y-1.5">
                                        <div class="h-3 w-32 rounded bg-gray-200"></div>
                                        <div class="h-2.5 w-20 rounded bg-gray-100"></div>
                                    </div>
                                    <div class="rounded-md bg-accent/10 px-2.5 py-1 text-xs font-medium text-accent">AI</div>
                                </div>
                                <div class="rounded-lg border border-gray-100 p-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-4 w-4 rounded border border-gray-200"></div>
                                        <div class="h-3 w-36 rounded bg-gray-100"></div>
                                    </div>
                                </div>
                                <div class="rounded-lg border border-gray-100 p-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-4 w-4 rounded border border-gray-200"></div>
                                        <div class="h-3 w-36 rounded bg-gray-100"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="absolute -bottom-4 -right-4 -z-10 h-72 w-72 rounded-full bg-accent/5 blur-3xl"></div>
                </div>
            </div>
        </section>

        <!-- Features -->
        <section class="border-t border-gray-100 px-6 py-24">
            <div class="mx-auto max-w-6xl">
                <div class="mx-auto max-w-xl text-center">
                    <h2 class="text-3xl font-bold tracking-tight lg:text-4xl">Everything you need</h2>
                    <p class="mt-3 text-base text-gray-500">A complete workspace for your notes, tasks, and ideas.</p>
                </div>
                <div class="mt-14 grid gap-4 lg:grid-cols-3">
                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-accent/10 text-accent">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M3 3h18v2H3V3zm0 16h18v2H3v-2zm0-8h18v2H3v-2zm0 4h18v2H3v-2zm0-8h18v2H3V7z"/></svg>
                        </div>
                        <h3 class="mt-4 text-sm font-semibold">Notes</h3>
                        <p class="mt-1 text-sm text-gray-500">Write and organise notes in folders. Auto-save keeps your work safe.</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-accent/10 text-accent">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M21 10.5h-4.5V6h-3v4.5H9v3h4.5V18h3v-4.5H21v-3zM6 18H3v-3h3v3zm0-9H3V6h3v3z"/></svg>
                        </div>
                        <h3 class="mt-4 text-sm font-semibold">AI Brainstorm</h3>
                        <p class="mt-1 text-sm text-gray-500">Brainstorm with DeepSeek AI. Get outlines, suggestions, and summaries.</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-accent/10 text-accent">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M20 6h-8l-2-2H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-6 10H6v-2h8v2zm4-4H6v-2h12v2z"/></svg>
                        </div>
                        <h3 class="mt-4 text-sm font-semibold">Projects</h3>
                        <p class="mt-1 text-sm text-gray-500">Group notes and tasks into projects. Stay organised by topic.</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-accent/10 text-accent">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 14l-5-5 1.41-1.41L12 14.17l7.59-7.59L21 8l-9 9z"/></svg>
                        </div>
                        <h3 class="mt-4 text-sm font-semibold">Todos</h3>
                        <p class="mt-1 text-sm text-gray-500">Track tasks with simple to-do lists. Toggle, filter, stay productive.</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-accent/10 text-accent">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92s2.92-1.31 2.92-2.92-1.31-2.92-2.92-2.92z"/></svg>
                        </div>
                        <h3 class="mt-4 text-sm font-semibold">Sharing</h3>
                        <p class="mt-1 text-sm text-gray-500">Share any note with a link. Viewable by anyone — no account needed.</p>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white p-5">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-accent/10 text-accent">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                        </div>
                        <h3 class="mt-4 text-sm font-semibold">Dashboard</h3>
                        <p class="mt-1 text-sm text-gray-500">See everything at a glance — recent notes, stats, and progress.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Testimonial -->
        <section class="border-t border-gray-100 px-6 py-20">
            <div class="mx-auto max-w-2xl text-center">
                <svg class="mx-auto h-6 w-6 text-gray-300" viewBox="0 0 24 24" fill="currentColor"><path d="M14.017 21v-7.391c0-5.704 3.731-9.57 8.983-10.609l.995 2.151c-2.432.917-3.995 3.638-3.995 5.849h4v10h-9.983zm-14.017 0v-7.391c0-5.704 3.748-9.57 9-10.609l.996 2.151c-2.433.917-3.996 3.638-3.996 5.849h3.983v10h-9.983z"/></svg>
                <blockquote class="mt-4 text-lg leading-relaxed text-gray-600">
                    "MindSpace has completely changed how I organise my thoughts. The AI brainstorm feature alone saved me hours of planning."
                </blockquote>
                <div class="mt-6 flex items-center justify-center gap-3">
                    <div class="h-9 w-9 rounded-full bg-gray-100 text-sm font-medium text-gray-600 flex items-center justify-center">KD</div>
                    <div class="text-left text-sm">
                        <p class="font-medium text-gray-900">Ketut Dana</p>
                        <p class="text-gray-500">Freelance Designer</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA -->
        <section class="border-t border-gray-100 px-6 py-20 text-center">
            <div class="mx-auto max-w-xl">
                <h2 class="text-3xl font-bold tracking-tight lg:text-4xl">Get started today</h2>
                <p class="mt-3 text-base text-gray-500">Free forever. No credit card needed.</p>
                <div class="mt-8 flex items-center justify-center gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-accent px-5 text-sm font-medium text-white no-underline transition-colors hover:bg-accent-light"
                    >
                        Go to Dashboard
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('register')"
                            class="inline-flex h-10 items-center justify-center rounded-lg bg-accent px-5 text-sm font-medium text-white no-underline transition-colors hover:bg-accent-light"
                        >
                            Get started free
                        </Link>
                        <Link
                            :href="route('login')"
                            class="inline-flex h-10 items-center justify-center rounded-lg border border-gray-200 bg-white px-5 text-sm font-medium text-gray-700 no-underline transition-colors hover:bg-gray-50"
                        >
                            Sign In
                        </Link>
                    </template>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer class="border-t border-gray-100 px-6 py-12">
            <div class="mx-auto max-w-6xl">
                <div class="grid gap-8 lg:grid-cols-4">
                    <div>
                        <span class="text-sm font-bold tracking-tight">MindSpace</span>
                        <p class="mt-2 text-xs text-gray-400">Your productivity hub.</p>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-widest text-gray-400">Product</h4>
                        <ul class="mt-4 space-y-2">
                            <li><Link :href="route('dashboard')" class="text-sm text-gray-500 no-underline transition-colors hover:text-gray-900">Dashboard</Link></li>
                            <li><Link :href="route('notes.index')" class="text-sm text-gray-500 no-underline transition-colors hover:text-gray-900">Notes</Link></li>
                            <li><Link :href="route('brainstorm.index')" class="text-sm text-gray-500 no-underline transition-colors hover:text-gray-900">Brainstorm</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-widest text-gray-400">Account</h4>
                        <ul class="mt-4 space-y-2">
                            <li><Link :href="route('login')" class="text-sm text-gray-500 no-underline transition-colors hover:text-gray-900">Log in</Link></li>
                            <li><Link :href="route('register')" class="text-sm text-gray-500 no-underline transition-colors hover:text-gray-900">Register</Link></li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-widest text-gray-400">Stack</h4>
                        <ul class="mt-4 space-y-2">
                            <li><span class="text-sm text-gray-500">Laravel</span></li>
                            <li><span class="text-sm text-gray-500">Vue  Inertia</span></li>
                            <li><span class="text-sm text-gray-500">DeepSeek AI</span></li>
                        </ul>
                    </div>
                </div>
                <div class="mt-12 border-t border-gray-100 pt-8 text-center text-xs text-gray-400">
                    &copy; {{ new Date().getFullYear() }} MindSpace.
                </div>
            </div>
        </footer>
    </div>
</template>
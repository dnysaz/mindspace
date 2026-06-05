<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import BackButton from '@/Components/BackButton.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, computed, onMounted, nextTick, watch } from 'vue';

const props = defineProps({ session: Object });

const chatForm = useForm({ prompt: '', personality: '' });
const messagesEndRef = ref(null);
const chatInputRef = ref(null);

const sessionUuid = computed(() => props.session?.uuid || window.location.pathname.split('/').pop());

// ── Load messages from localStorage as backup ──
const localKey = computed(() => `brainstorm_messages_${sessionUuid.value}`);

const localMessages = ref(null);

function loadLocalMessages() {
    try {
        const stored = localStorage.getItem(localKey.value);
        if (stored) localMessages.value = JSON.parse(stored);
    } catch {}
}

function saveLocalMessages(msgs) {
    try {
        localStorage.setItem(localKey.value, JSON.stringify(msgs));
    } catch {}
}

onMounted(() => {
    loadLocalMessages();
    const personality = localStorage.getItem('brainstorm_personality') || '';
    chatForm.personality = personality;
    nextTick(() => {
        messagesEndRef.value?.scrollIntoView({ behavior: 'instant' });
        chatInputRef.value?.focus();
    });
});

// ── Merge server messages with local backup ──
const allMessages = computed(() => {
    const serverMsgs = props.session.messages || [];
    const localMsgs = localMessages.value;

    // If local has more messages than server, use local (optimistic)
    if (localMsgs && localMsgs.length > serverMsgs.length) {
        return localMsgs;
    }
    return serverMsgs;
});

// ── Send message ──
const sending = ref(false);

function sendMessage() {
    if (!chatForm.prompt.trim() || sending.value) return;

    const prompt = chatForm.prompt.trim();
    const newMsg = { role: 'user', content: prompt };

    // Optimistic update: show message immediately
    const currentMsgs = [...allMessages.value, newMsg];
    localMessages.value = currentMsgs;
    saveLocalMessages(currentMsgs);

    chatForm.prompt = '';
    autoResize();
    sending.value = true;

    fetch(route('brainstorm.chat', { brainstormSession: sessionUuid.value }), {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
        },
        body: JSON.stringify({ prompt }),
    })
    .then(r => r.json())
    .then(data => {
        localMessages.value = data.messages;
        saveLocalMessages(data.messages);
        localStorage.removeItem(localKey.value);
        sending.value = false;
    })
    .catch(() => {
        loadLocalMessages();
        sending.value = false;
    });

    setTimeout(() => chatInputRef.value?.focus(), 50);
}

// ── Auto-resize textarea ──
function autoResize() {
    const el = chatInputRef.value;
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 250) + 'px';
}

// ── Keyboard shortcuts: Enter=send, Shift+Enter=newline ──
function handleKeydown(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

// ── Scroll on new messages ──
watch(allMessages, () => {
    nextTick(() => {
        messagesEndRef.value?.scrollIntoView({ behavior: 'smooth' });
    });
}, { deep: true });

// ── Save as Note ──
const saveToast = ref(false);
let saveTimer = null;

function saveAsNote() {
    if (saveTimer) return;
    saveToast.value = true;

    fetch(route('brainstorm.save-as-note', { brainstormSession: sessionUuid.value }), {
        method: 'POST',
        keepalive: true,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '',
        },
    })
    .then(r => r.json())
    .then(data => {
        if (data.note_id) {
            window.__brainstormNoteId = data.note_id;
            localStorage.setItem('brainstorm_pending_note', String(data.note_id));
        }
    })
    .finally(() => {});

    saveTimer = setTimeout(() => {
        saveToast.value = false;
        saveTimer = null;
    }, 15000);
}

// ── Render markdown-like content ──
function renderContent(text) {
    if (!text) return '';
    let html = text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/```([\s\S]*?)```/g, '<pre class="my-3 overflow-x-auto rounded-lg bg-gray-900 p-4 text-xs leading-relaxed text-gray-100"><code>$1</code></pre>')
        .replace(/`([^`]+)`/g, '<code class="rounded bg-gray-100 px-1.5 py-0.5 text-xs font-mono text-pink-600">$1</code>')
        .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
        .replace(/\*([^*]+)\*/g, '<em>$1</em>')
        .replace(/^### (.+)$/gm, '<h3 class="mt-4 mb-2 text-base font-bold text-gray-900">$1</h3>')
        .replace(/^## (.+)$/gm, '<h2 class="mt-5 mb-2 text-lg font-bold text-gray-900">$1</h2>')
        .replace(/^# (.+)$/gm, '<h1 class="mt-5 mb-3 text-xl font-bold text-gray-900">$1</h1>')
        .replace(/^- (.+)$/gm, '<li class="ml-4 list-disc text-gray-700">$1</li>')
        .replace(/^\d+\. (.+)$/gm, '<li class="ml-4 list-decimal text-gray-700">$1</li>')
        .replace(/\n\n/g, '</p><p class="mb-3 leading-relaxed">')
        .replace(/\n/g, '<br/>');

    return `<p class="mb-3 leading-relaxed">${html}</p>`;
}


</script>

<template>
    <Head :title="'Brainstorm: ' + session.title" />
    <AuthenticatedLayout>
        <div class="mx-auto flex w-full max-w-5xl flex-col lg:h-[calc(100vh-65px)]">
            <!-- Header -->
            <div class="flex shrink-0 flex-wrap items-center gap-2 border-b border-gray-100 px-4 py-3">
                <BackButton @click="router.visit(route('brainstorm.index'))" />
                <span class="flex-1 text-sm font-medium text-gray-700 line-clamp-1">{{ session.title }}</span>
                <button
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-gray-500 transition-all hover:bg-accent/10 hover:text-accent"
                    @click="saveAsNote"
                >
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2zM17 21v-7H7v7M7 3v5h8V3"/></svg>
                    Simpan Catatan
                </button>
            </div>

            <!-- Messages -->
            <div class="flex-1 overflow-y-auto px-4">
                <div class="mx-auto max-w-2xl py-8">
                    <div v-if="!allMessages.length" class="flex flex-col items-center justify-center py-20 text-center">
                        <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-accent/10">
                            <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" class="text-accent"><path d="M13 2L3 14h9v8l10-12h-9V2z"/></svg>
                        </div>
                        <p class="text-sm text-gray-400">Belum ada pesan</p>
                    </div>

                    <div v-for="(msg, i) in allMessages" :key="i" class="mb-6 last:mb-0">
                        <div v-if="msg.role === 'user'" class="flex justify-end">
                            <div class="max-w-[75%] rounded-2xl rounded-br-sm bg-accent px-4 py-2.5 text-sm leading-relaxed text-white/90">
                                <div class="whitespace-pre-wrap">{{ msg.content }}</div>
                            </div>
                        </div>

                        <div v-else class="flex items-start gap-3">
                            <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-accent/10 text-accent">
                                <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M13 2L3 14h9v8l10-12h-9V2z"/></svg>
                            </div>
                            <div class="min-w-0 rounded-2xl rounded-bl-sm bg-gray-50 px-4 py-2.5 text-sm leading-relaxed text-gray-700">
                                <div class="max-w-none" v-html="renderContent(msg.content)"></div>
                            </div>
                        </div>
                    </div>

                    <div v-if="sending" class="mb-6 flex items-start gap-3">
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-accent/10 text-accent">
                            <svg viewBox="0 0 24 24" width="12" height="12" fill="currentColor"><path d="M13 2L3 14h9v8l10-12h-9V2z"/></svg>
                        </div>
                        <div class="rounded-2xl rounded-bl-sm bg-gray-50 px-4 py-3 text-sm text-gray-400">
                            <span class="animate-pulse">****</span>
                        </div>
                    </div>

                    <div ref="messagesEndRef"></div>
                </div>
            </div>

            <!-- Input -->
            <div class="shrink-0 px-4 pb-3 pt-2">
                <div class="mx-auto max-w-2xl">
                    <div class="relative flex items-end gap-2 rounded-3xl border border-gray-200 bg-gray-50 px-5 py-3 transition-all focus-within:border-gray-300">
                        <textarea
                            ref="chatInputRef"
                            v-model="chatForm.prompt"
                            rows="1"
                            placeholder="Ketik pesan..."
                            class="max-h-40 min-h-[52px] w-full resize-none border-0 bg-transparent py-2 text-base leading-relaxed text-gray-900 placeholder-gray-400 outline-none ring-0 focus:outline-none focus:ring-0 focus-visible:outline-none"
                            @keydown="handleKeydown"
                            @input="autoResize"
                            :disabled="sending"
                        ></textarea>
                        <button
                            type="button"
                            :disabled="sending || !chatForm.prompt.trim()"
                            class="mb-0.5 inline-flex shrink-0 cursor-pointer items-center justify-center rounded-xl p-2.5 text-white transition-all disabled:opacity-30 focus:outline-none focus:ring-0 focus-visible:outline-none"
                            :class="chatForm.prompt.trim() && !sending ? 'bg-accent hover:bg-accent-light' : 'bg-gray-300'"
                            @click="sendMessage"
                        >
                            <svg v-if="sending" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                            </svg>
                            <svg v-else viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
                        </button>
                    </div>
                    <p class="mt-1.5 text-center text-[11px] text-gray-400">Enter kirim &middot; Shift+Enter baris baru</p>
                </div>
            </div>
        </div>

        <!-- Save Toast -->
        <div v-if="saveToast" class="fixed bottom-6 right-6 z-50 flex items-center gap-3 rounded-2xl bg-gray-900 px-5 py-3 text-sm text-white">
            <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
            </svg>
            Menyimpan catatan... (butuh ~30 detik, kamu bisa lanjut kerja di menu lain)
        </div>
    </AuthenticatedLayout>
</template>

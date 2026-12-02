@extends('layouts.app')

@section('title', 'Asisten GRACE')

@section('content')
@include('layouts.sidebar')

<!-- Main Content -->
<div class="lg:ml-20 h-screen flex flex-col bg-slate-50 overflow-hidden">
    @include('layouts.header')

    <!-- Gemini-Web-style 3-Column Chat App Layout -->
    <main class="flex-1 flex overflow-hidden h-[calc(100vh-4rem)] relative">
        <!-- Mobile Backdrop for Sessions Sidebar -->
        <div id="sessionsBackdrop" class="hidden fixed inset-0 bg-slate-900/40 z-30 md:hidden" onclick="toggleSessionsSidebar(false)"></div>

        <!-- Left Panel: Chat Sessions Sidebar (Gemini Web Style) -->
        <aside id="sessionsSidebar" class="fixed md:static inset-y-0 left-0 z-40 w-72 bg-white border-r border-slate-200 flex flex-col flex-shrink-0 transform -translate-x-full md:translate-x-0 transition-transform duration-200 ease-in-out">
            <!-- Sidebar Header + New Chat Button -->
            <div class="p-4 border-b border-slate-200 flex flex-col gap-3 flex-shrink-0">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-comments text-blue-600 text-sm"></i>
                        <h3 class="text-sm font-bold text-slate-800">Sesi Percakapan</h3>
                    </div>
                    <button type="button" onclick="toggleSessionsSidebar(false)" class="md:hidden p-1.5 text-slate-400 hover:text-slate-600 rounded-lg">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <button type="button" onclick="createNewSession()" class="w-full py-2.5 px-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-semibold flex items-center justify-center gap-2 shadow-sm transition-colors">
                    <i class="fa-solid fa-plus"></i>
                    <span>Percakapan Baru</span>
                </button>

                <!-- Search Sessions -->
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="sessionSearchInput" oninput="renderSessionsList()" placeholder="Cari topik atau percakapan..."
                        class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all">
                </div>
            </div>

            <!-- Sessions List -->
            <div id="sessionsList" class="flex-1 overflow-y-auto p-2.5 space-y-1.5">
                <!-- Rendered dynamically via JS -->
            </div>

            <!-- Sidebar Footer -->
            <div id="sessionsFooter" class="px-4 py-2.5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400 flex-shrink-0">
                <span id="sessionCountLabel">0 sesi</span>
                <button type="button" id="deleteAllSessionsBtn" onclick="confirmDeleteAllSessions()" class="hidden text-red-500 hover:text-red-700 font-medium transition-colors">
                    Hapus Semua
                </button>
            </div>
        </aside>

        <!-- Center Panel: Chat conversation -->
        <div class="flex-1 flex flex-col bg-slate-50 relative min-w-0" id="chatAreaPanel">
            <!-- Active Chat Header -->
            <div class="h-16 px-4 md:px-6 bg-white border-b border-slate-200 flex items-center justify-between gap-3 flex-shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <!-- Mobile Sessions Drawer Toggle -->
                    <button type="button" onclick="toggleSessionsSidebar(true)" class="md:hidden p-2 -ml-1 hover:bg-slate-100 rounded-xl text-slate-600 transition-colors" title="Daftar Sesi">
                        <i class="fa-solid fa-bars-staggered text-base"></i>
                    </button>

                    <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white flex-shrink-0 shadow-sm">
                        <i class="fa-solid fa-robot text-base"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 min-w-0">
                            <h3 id="activeChatTitle" class="text-sm font-bold text-slate-800 truncate">Asisten GRACE</h3>
                        </div>
                        <div id="activeContextBadges" class="flex items-center gap-1.5 flex-wrap mt-0.5">
                            <span class="text-[10px] text-slate-400 font-medium truncate">AI assistant for searching real-time data and report summaries in GRACE</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 relative flex-shrink-0">
                    <button id="menuDropdownBtn" class="p-2 hover:bg-slate-100 rounded-xl text-slate-500 transition-colors" title="Menu" onclick="toggleMenuDropdown(event)">
                        <i class="fa-solid fa-ellipsis-vertical text-lg"></i>
                    </button>

                    <!-- Dropdown Menu -->
                    <div id="menuDropdown" class="hidden absolute right-0 top-11 w-48 bg-white border border-slate-200 rounded-xl shadow-lg z-50 py-1.5 transform origin-top-right transition-all">
                        <button onclick="triggerDeleteActiveSession(event)" class="w-full text-left px-4 py-2 text-[14px] text-red-600 hover:bg-red-50 flex items-center gap-2 transition-colors">
                            <i class="fa-solid fa-trash-can text-[14px]"></i>
                            <span>Hapus Sesi Ini</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Info Notice -->
            <div class="px-6 py-2 bg-blue-50/70 border-b border-blue-100 text-[11px] text-slate-600 flex items-center justify-center gap-2 flex-shrink-0 text-center">
                <i class="fa-solid fa-circle-info text-blue-500"></i>
                <span>Asisten ini hanya menjawab pertanyaan yang berkaitan dengan aplikasi <strong>GRACE</strong>. Setiap sesi menyimpan topik &amp; periode bahasan masing-masing agar jawaban lebih akurat.</span>
            </div>

            <!-- Messages Stream -->
            <div class="flex-1 overflow-y-auto p-4 md:p-6 space-y-4 flex flex-col" id="messagesContainer">
                <!-- Chat history will be loaded dynamically here -->
            </div>

            <!-- Chat Footer Input -->
            <div class="p-4 bg-white border-t border-slate-200 flex-shrink-0">
                <form id="chatForm" onsubmit="sendChatMessage(event)" class="flex items-center gap-3">
                    <div class="flex-1 relative">
                        <input type="text" id="messageInput" placeholder="Ask GRACE Helper..."
                            class="w-full py-2.5 pl-4 pr-12 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none transition-all" autocomplete="off">
                    </div>
                    <button type="submit" id="sendBtn" class="p-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl shadow-md transition-colors flex items-center justify-center">
                        <i class="fa-solid fa-paper-plane text-sm"></i>
                    </button>
                </form>
            </div>
        </div>
    </main>
</div>

<!-- Custom Professional Delete Confirmation Modal -->
<div id="deleteConfirmModal" class="fixed inset-0 z-50 hidden">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-900/60 transition-opacity" onclick="closeDeleteModal()"></div>

    <!-- Modal Content -->
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-md transform transition-all shadow-xl">
            <!-- Header -->
            <div class="p-6 text-center">
                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4">
                    <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h3 id="deleteModalTitle" class="text-xl font-bold text-slate-800 mb-2">Hapus Sesi Percakapan</h3>
                <p id="deleteModalDesc" class="text-slate-500 text-sm">Apakah Anda yakin ingin menghapus sesi percakapan ini? Tindakan ini tidak dapat dibatalkan.</p>
            </div>

            <!-- Footer Buttons -->
            <div class="flex gap-3 p-6 pt-0">
                <button type="button" onclick="closeDeleteModal()"
                    class="flex-1 px-4 py-3 bg-slate-100 text-slate-700 rounded-xl font-semibold hover:bg-slate-200 transition-colors text-sm">
                    Batal
                </button>
                <button type="button" onclick="executeDelete()"
                    class="flex-1 px-4 py-3 bg-red-600 text-white rounded-xl font-semibold hover:bg-red-700 transition-colors text-sm">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Custom Page Style for Smooth Flex Layout -->
<style>
    body {
        overflow: hidden;
    }
</style>
@endsection

@push('scripts')
<script>
    const loggedInUserId = @json(Auth::id() ?? 'guest');
    const loggedInUserName = @json(Auth::user()?->full_name ?? Auth::user()?->username ?? 'User');
    const SESSIONS_STORAGE_KEY = `grace_chat_sessions_v1_${loggedInUserId}`;
    const ACTIVE_SESSION_STORAGE_KEY = `grace_active_session_v1_${loggedInUserId}`;
    const LEGACY_STORAGE_KEY = 'grace_chat_messages';

    let chatSessions = [];
    let activeSessionId = null;
    let deleteTarget = null; // { type: 'single', id } | { type: 'all' }
    const pendingSessionIds = new Set();

    function getDefaultGreeting() {
        return `Halo ${loggedInUserName}! Ada yang bisa saya bantu terkait data temuan Genba di GRACE hari ini? Coba tanyakan hal-hal seperti ringkasan temuan Genba, temuan yang belum di-approve, temuan rejected, atau departemen dengan temuan terbanyak.`;
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function createBlankSession() {
        const now = Date.now();
        return {
            id: `sess_${now}_${Math.random().toString(36).slice(2, 7)}`,
            title: 'Percakapan Baru',
            messages: [{
                sender: 'left',
                text: getDefaultGreeting()
            }],
            context: {
                topic: null,
                period: null,
                period_source: null
            },
            createdAt: now,
            updatedAt: now
        };
    }

    function getActiveSession() {
        return chatSessions.find(s => s.id === activeSessionId) || null;
    }

    function saveSessionsToStorage() {
        localStorage.setItem(SESSIONS_STORAGE_KEY, JSON.stringify(chatSessions));
        if (activeSessionId) {
            localStorage.setItem(ACTIVE_SESSION_STORAGE_KEY, activeSessionId);
        }
    }

    function formatSessionTime(ts) {
        if (!ts) return '';
        const d = new Date(ts);
        const now = new Date();
        const isToday = d.toDateString() === now.toDateString();
        if (isToday) {
            return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        }
        return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' });
    }

    // Toggle Left Sessions Sidebar (for mobile/tablet)
    function toggleSessionsSidebar(open) {
        const sidebar = document.getElementById('sessionsSidebar');
        const backdrop = document.getElementById('sessionsBackdrop');
        if (!sidebar || !backdrop) return;
        if (open) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    }

    // Toggle Menu Dropdown
    function toggleMenuDropdown(e) {
        e.stopPropagation();
        const menu = document.getElementById('menuDropdown');
        menu.classList.toggle('hidden');
    }

    function triggerDeleteActiveSession(e) {
        e.stopPropagation();
        document.getElementById('menuDropdown').classList.add('hidden');
        if (activeSessionId) {
            confirmDeleteSession(activeSessionId, e);
        }
    }

    // Close dropdown on click outside
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('menuDropdown');
        const btn = document.getElementById('menuDropdownBtn');
        if (menu && !menu.classList.contains('hidden') && !menu.contains(e.target) && e.target !== btn && !btn.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });

    // Quick prompt template helper
    function usePrompt(text) {
        const input = document.getElementById('messageInput');
        input.value = text;
        input.focus();
    }

    // Render left sessions sidebar
    function renderSessionsList() {
        const listEl = document.getElementById('sessionsList');
        const countEl = document.getElementById('sessionCountLabel');
        const deleteAllBtn = document.getElementById('deleteAllSessionsBtn');
        const query = (document.getElementById('sessionSearchInput')?.value || '').trim().toLowerCase();

        const sorted = [...chatSessions].sort((a, b) => (b.updatedAt || 0) - (a.updatedAt || 0));
        const filtered = query
            ? sorted.filter(s => {
                const hay = `${s.title || ''} ${s.context?.topic || ''} ${s.context?.period || ''}`.toLowerCase();
                return hay.includes(query);
            })
            : sorted;

        if (countEl) {
            countEl.textContent = `${chatSessions.length} sesi`;
        }
        if (deleteAllBtn) {
            deleteAllBtn.classList.toggle('hidden', chatSessions.length <= 1);
        }

        if (!listEl) return;

        if (filtered.length === 0) {
            listEl.innerHTML = `
                <div class="text-center py-8 px-3 text-xs text-slate-400">
                    <i class="fa-regular fa-comment-dots text-lg mb-2 block"></i>
                    <span>Tidak ada sesi ditemukan</span>
                </div>
            `;
            return;
        }

        listEl.innerHTML = filtered.map(session => {
            const isActive = session.id === activeSessionId;
            const activeCls = isActive
                ? 'bg-blue-50/90 border-blue-200 text-blue-800 shadow-sm'
                : 'bg-transparent border-transparent text-slate-700 hover:bg-slate-50';
            const iconCls = isActive ? 'text-blue-600' : 'text-slate-400';

            const timeLabel = formatSessionTime(session.updatedAt);

            return `
                <div onclick="switchSession('${session.id}')"
                    class="group flex items-center gap-2.5 p-2.5 rounded-xl border cursor-pointer transition-all ${activeCls}">
                    <div class="flex-shrink-0 ${iconCls}">
                        <i class="fa-regular fa-message text-xs"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-xs font-semibold truncate">${escapeHtml(session.title || 'Percakapan Baru')}</p>
                            <span class="text-[10px] text-slate-400 flex-shrink-0">${escapeHtml(timeLabel)}</span>
                        </div>
                    </div>
                    <button type="button" onclick="confirmDeleteSession('${session.id}', event)"
                        class="opacity-70 md:opacity-0 md:group-hover:opacity-100 p-1 text-slate-400 hover:text-red-600 rounded-lg transition-all flex-shrink-0"
                        title="Hapus Sesi">
                        <i class="fa-solid fa-trash-can text-[11px]"></i>
                    </button>
                </div>
            `;
        }).join('');
    }

    // Keep header clean with static title & description (session context remains active in background & sidebar)
    function renderActiveSessionHeader() {
        const titleEl = document.getElementById('activeChatTitle');
        const badgesEl = document.getElementById('activeContextBadges');
        if (titleEl) {
            titleEl.textContent = 'Asisten GRACE';
        }
        if (badgesEl) {
            badgesEl.innerHTML = `<span class="text-[10px] text-slate-400 font-medium truncate">AI assistant for searching real-time data and report summaries in GRACE</span>`;
        }
    }

    function renderActiveSessionMessages() {
        const container = document.getElementById('messagesContainer');
        const session = getActiveSession();
        if (!container || !session) return;

        container.innerHTML = '';
        session.messages.forEach(msg => {
            appendMessageToContainer(msg.sender, msg.text, false, msg.model || null);
        });

        // Show starter prompt chips cleanly inside new sessions without using a right sidebar
        const hasUserMessage = session.messages.some(m => m.sender === 'right');
        if (!hasUserMessage) {
            const prompts = [
                'Temuan Genba hari ini ada berapa?',
                'Temuan Genba yang belum di-approve ada berapa?',
                'Berapa total temuan Genba saat ini?',
                'Departemen apa yang paling banyak temuan Genba bulan ini?'
            ];
            const chipsHtml = `
                <div class="pl-10 flex flex-wrap gap-2 max-w-3xl">
                    ${prompts.map(p => `
                        <button type="button" onclick="usePrompt('${p}')"
                            class="text-left text-xs bg-white hover:bg-blue-50 hover:text-blue-700 hover:border-blue-200 text-slate-600 px-3.5 py-2 rounded-xl border border-slate-200 shadow-sm transition-colors">
                            "${p}"
                        </button>
                    `).join('')}
                </div>
            `;
            container.insertAdjacentHTML('beforeend', chipsHtml);
        }

        if (pendingSessionIds.has(session.id)) {
            appendThinkingIndicator(container);
        }

        container.scrollTop = container.scrollHeight;
    }

    function appendThinkingIndicator(container) {
        if (!container) return;
        const loadingId = "ai-thinking-indicator";
        const existingLoader = document.getElementById(loadingId);
        if (existingLoader) existingLoader.remove();

        const loadingHtml = `
            <div class="flex items-start gap-3 max-w-[85%] self-start animate-pulse" id="${loadingId}">
                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white text-xs flex-shrink-0">
                    <i class="fa-solid fa-robot"></i>
                </div>
                <div class="flex flex-col gap-1">
                    <div class="bg-white px-4 py-2.5 rounded-[20px] rounded-bl-none border border-slate-200 shadow-sm text-xs font-semibold text-slate-400">
                        Sedang berpikir...
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', loadingHtml);
    }

    function switchSession(sessionId) {
        if (!chatSessions.some(s => s.id === sessionId)) return;
        activeSessionId = sessionId;
        saveSessionsToStorage();
        renderSessionsList();
        renderActiveSessionHeader();
        renderActiveSessionMessages();
        toggleSessionsSidebar(false);
        document.getElementById('messageInput')?.focus();
    }

    function createNewSession() {
        const current = getActiveSession();
        // Reuse current session if it has no user messages yet
        if (current && !current.messages.some(m => m.sender === 'right')) {
            toggleSessionsSidebar(false);
            document.getElementById('messageInput')?.focus();
            return;
        }

        const fresh = createBlankSession();
        chatSessions.unshift(fresh);
        activeSessionId = fresh.id;
        saveSessionsToStorage();
        renderSessionsList();
        renderActiveSessionHeader();
        renderActiveSessionMessages();
        toggleSessionsSidebar(false);
        document.getElementById('messageInput')?.focus();
    }

    // Delete modal controls
    function confirmDeleteSession(sessionId, e) {
        if (e) e.stopPropagation();
        deleteTarget = { type: 'single', id: sessionId };
        const session = chatSessions.find(s => s.id === sessionId);
        document.getElementById('deleteModalTitle').textContent = 'Hapus Sesi Percakapan';
        document.getElementById('deleteModalDesc').textContent = session
            ? `Apakah Anda yakin ingin menghapus sesi "${session.title}"? Tindakan ini tidak dapat dibatalkan.`
            : 'Apakah Anda yakin ingin menghapus sesi percakapan ini?';
        document.getElementById('deleteConfirmModal').classList.remove('hidden');
    }

    function confirmDeleteAllSessions() {
        deleteTarget = { type: 'all' };
        document.getElementById('deleteModalTitle').textContent = 'Hapus Semua Sesi';
        document.getElementById('deleteModalDesc').textContent = 'Apakah Anda yakin ingin menghapus seluruh riwayat sesi percakapan? Tindakan ini tidak dapat dibatalkan.';
        document.getElementById('deleteConfirmModal').classList.remove('hidden');
    }

    function closeDeleteModal() {
        deleteTarget = null;
        document.getElementById('deleteConfirmModal').classList.add('hidden');
    }

    function executeDelete() {
        if (!deleteTarget) {
            closeDeleteModal();
            return;
        }

        if (deleteTarget.type === 'all') {
            const fresh = createBlankSession();
            chatSessions = [fresh];
            activeSessionId = fresh.id;
        } else if (deleteTarget.type === 'single') {
            chatSessions = chatSessions.filter(s => s.id !== deleteTarget.id);
            if (chatSessions.length === 0) {
                const fresh = createBlankSession();
                chatSessions = [fresh];
                activeSessionId = fresh.id;
            } else if (activeSessionId === deleteTarget.id) {
                const sorted = [...chatSessions].sort((a, b) => (b.updatedAt || 0) - (a.updatedAt || 0));
                activeSessionId = sorted[0].id;
            }
        }

        saveSessionsToStorage();
        renderSessionsList();
        renderActiveSessionHeader();
        renderActiveSessionMessages();
        closeDeleteModal();
    }

    // Load sessions from localStorage (with one-time migration from legacy single-chat storage)
    function loadChatSessions() {
        try {
            const raw = localStorage.getItem(SESSIONS_STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    chatSessions = parsed;
                }
            }
        } catch (e) {
            chatSessions = [];
        }

        // Migrate legacy single chat if present and no v1 sessions exist yet
        if (chatSessions.length === 0) {
            try {
                const legacyRaw = localStorage.getItem(LEGACY_STORAGE_KEY);
                if (legacyRaw) {
                    const legacyMsgs = JSON.parse(legacyRaw);
                    if (Array.isArray(legacyMsgs) && legacyMsgs.some(m => m.sender === 'right')) {
                        const firstUser = legacyMsgs.find(m => m.sender === 'right');
                        const migrated = createBlankSession();
                        migrated.messages = legacyMsgs;
                        migrated.title = (firstUser?.text || 'Percakapan Sebelumnya').slice(0, 38);
                        chatSessions = [migrated];
                    }
                    localStorage.removeItem(LEGACY_STORAGE_KEY);
                }
            } catch (e) {
                // ignore
            }
        }

        if (chatSessions.length === 0) {
            chatSessions = [createBlankSession()];
        }

        const storedActive = localStorage.getItem(ACTIVE_SESSION_STORAGE_KEY);
        if (storedActive && chatSessions.some(s => s.id === storedActive)) {
            activeSessionId = storedActive;
        } else {
            const sorted = [...chatSessions].sort((a, b) => (b.updatedAt || 0) - (a.updatedAt || 0));
            activeSessionId = sorted[0].id;
        }

        saveSessionsToStorage();
        renderSessionsList();
        renderActiveSessionHeader();
        renderActiveSessionMessages();
    }

    // Helper function to append message html to container
    function appendMessageToContainer(sender, text, animate = true, model = null) {
        const container = document.getElementById('messagesContainer');
        const animationClass = animate ? 'animate-fade-in' : '';
        let msgHtml = '';

        if (sender === 'left') {
            const modelBadge = model
                ? `<span class="text-[10px] text-slate-400 px-1">${escapeHtml(model)}</span>`
                : '';
            msgHtml = `
                <div class="flex items-start gap-2.5 max-w-[85%] md:max-w-[78%] self-start ${animationClass}">
                    <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-500 flex items-center justify-center text-white text-xs flex-shrink-0 shadow-sm mt-0.5">
                        <i class="fa-solid fa-robot"></i>
                    </div>
                    <div class="flex flex-col gap-1 min-w-0">
                        <div class="w-fit bg-white px-4 py-2.5 rounded-2xl rounded-tl-[4px] border border-slate-200/80 shadow-sm text-sm text-slate-700 leading-relaxed">
                            ${text}
                        </div>
                        ${modelBadge}
                    </div>
                </div>
            `;
        } else {
            msgHtml = `
                <div class="flex items-start gap-2.5 max-w-[85%] md:max-w-[78%] self-end flex-row-reverse ${animationClass}">
                    <div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-600 text-xs flex-shrink-0 border border-slate-300/80 shadow-sm mt-0.5">
                        <i class="fa-solid fa-user"></i>
                    </div>
                    <div class="flex flex-col gap-1 items-end min-w-0">
                        <div class="w-fit bg-blue-600 px-4 py-2.5 rounded-2xl rounded-tr-[4px] shadow-sm text-sm text-white leading-relaxed">
                            ${escapeHtml(text)}
                        </div>
                    </div>
                </div>
            `;
        }

        container.insertAdjacentHTML('beforeend', msgHtml);
    }

    // Send chat message
    function sendChatMessage(e) {
        e.preventDefault();
        const input = document.getElementById('messageInput');
        const text = input.value.trim();
        if (!text) return;

        const session = getActiveSession();
        if (!session) return;

        // Clear initial default greeting when user sends their first message in this session
        const isFirstUserMessage = !session.messages.some(m => m.sender === 'right');
        if (isFirstUserMessage && session.messages.length === 1 && session.messages[0].sender === 'left') {
            const container = document.getElementById('messagesContainer');
            container.innerHTML = '';
            session.messages = [];
            session.title = text.length > 36 ? text.slice(0, 36) + '...' : text;
        }

        // Push User Message to active session and save
        session.messages.push({
            sender: 'right',
            text: text
        });
        session.updatedAt = Date.now();
        saveSessionsToStorage();
        renderSessionsList();
        renderActiveSessionHeader();

        // Render to container immediately
        appendMessageToContainer('right', text, true);
        const container = document.getElementById('messagesContainer');
        container.scrollTop = container.scrollHeight;

        // Reset input field
        input.value = "";

        // Trigger AI Agent Thinking Indicator and Response scoped to this session
        triggerAiResponse(session.id, text);
    }

    // Real AI response generator via backend proxy
    function triggerAiResponse(targetSessionId, userText) {
        const container = document.getElementById('messagesContainer');
        const targetSession = chatSessions.find(s => s.id === targetSessionId);
        if (!targetSession) return;

        pendingSessionIds.add(targetSessionId);

        // Thinking Indicator
        if (activeSessionId === targetSessionId) {
            appendThinkingIndicator(container);
            container.scrollTop = container.scrollHeight;
        }

        fetch("{{ route('agent.chat.send') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute("content")
            },
            body: JSON.stringify({
                message: userText,
                history: targetSession.messages.slice(0, -1),
                session_context: targetSession.context || {}
            })
        })
        .then(res => res.json())
        .then(data => {
            pendingSessionIds.delete(targetSessionId);
            if (activeSessionId === targetSessionId) {
                const indicator = document.getElementById('ai-thinking-indicator');
                if (indicator) indicator.remove();
            }

            const responseText = data.response;
            const responseModel = data.model || null;

            targetSession.messages.push({
                sender: 'left',
                text: responseText,
                model: responseModel
            });
            targetSession.updatedAt = Date.now();

            if (data.context) {
                targetSession.context = {
                    topic: data.context.topic || null,
                    category_ids: data.context.category_ids || null,
                    category_label: data.context.category_label || null,
                    period: data.context.period || null,
                    period_source: data.context.period_source || null
                };
                if (data.context.session_title) {
                    targetSession.title = data.context.session_title;
                }
            }

            saveSessionsToStorage();
            renderSessionsList();

            if (activeSessionId === targetSessionId) {
                renderActiveSessionHeader();
                appendMessageToContainer('left', responseText, true, responseModel);
                container.scrollTop = container.scrollHeight;
            }
        })
        .catch(err => {
            console.error(err);
            pendingSessionIds.delete(targetSessionId);
            if (activeSessionId === targetSessionId) {
                const indicator = document.getElementById('ai-thinking-indicator');
                if (indicator) indicator.remove();
            }

            if (activeSessionId === targetSessionId) {
                const errMsg = 'Maaf, terjadi kesalahan koneksi saat memproses permintaan Anda.';
                const aiMsgHtml = `
                    <div class="flex items-start gap-3 max-w-[85%] self-start">
                        <div class="w-8 h-8 rounded-full bg-red-100 text-red-600 flex items-center justify-center text-xs flex-shrink-0">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <div class="flex flex-col gap-1">
                            <div class="bg-red-50 border border-red-200 px-4 py-3 rounded-[20px] rounded-bl-none text-sm text-red-800 leading-relaxed">
                                ${errMsg}
                            </div>
                        </div>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', aiMsgHtml);
                container.scrollTop = container.scrollHeight;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadChatSessions();
    });
</script>
@endpush

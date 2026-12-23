
@extends('layouts.app')

@section('title', 'AI Chat')

@section('content_header')
    <div class="container-fluid">
        <h1 class="m-0">AI Chat</h1>
        <p class="text-muted mb-0">Percakapan dengan asisten AI lokal.</p>
    </div>
@endsection

@section('content')
<style>
    .chat-layout {
        min-height: 72vh;
    }

    .session-card,
    .conversation-card {
        border-radius: 10px;
        overflow: hidden;
        height: 100%;
    }

    .session-card {
        min-height: 72vh;
    }

    .session-list {
        max-height: 58vh;
        overflow-y: auto;
        padding: 0;
        margin: 0;
    }

    .chat-session {
        list-style: none;
        margin-bottom: 8px;
    }

    .chat-session a {
        display: block;
        padding: 11px 12px;
        border-radius: 7px;
        color: inherit;
        text-decoration: none;
        transition: background .2s;
    }

    .chat-session a:hover {
        background: rgba(128, 128, 128, .12);
    }

    .chat-session.active a {
        background: rgba(0, 123, 255, .15);
        border-left: 3px solid #007bff;
    }

    .session-name {
        display: block;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .session-date {
        display: block;
        font-size: 12px;
        margin-top: 4px;
        color: #999;
    }

    .conversation-card {
        min-height: 72vh;
        display: flex;
        flex-direction: column;
    }

    .conversation-header {
        padding: 18px;
    }

    .conversation-settings {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-top: 16px;
    }

    .setting-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .conversation-messages {
        flex: 1;
        min-height: 350px;
        max-height: 55vh;
        overflow-y: auto;
        padding: 22px;
        background: rgba(128, 128, 128, .035);
    }

    .message-row {
        display: flex;
        margin-bottom: 20px;
        align-items: flex-start;
        gap: 10px;
    }

    .message-row.user {
        justify-content: flex-end;
    }

    .message-avatar {
        width: 34px;
        height: 34px;
        min-width: 34px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(128, 128, 128, .18);
        font-size: 15px;
    }

    .message-row.user .message-avatar {
        order: 2;
        background: #007bff;
        color: white;
    }

    .message-content {
        max-width: 82%;
    }

    .message-name {
        font-size: 12px;
        font-weight: 600;
        margin-bottom: 5px;
        color: #999;
    }

    .message-bubble {
        padding: 11px 15px;
        border-radius: 12px;
        line-height: 1.65;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        background: rgba(128, 128, 128, .13);
    }

    .message-row.user .message-bubble {
        background: #007bff;
        color: white;
        border-bottom-right-radius: 3px;
    }

    .message-row.assistant .message-bubble {
        border-bottom-left-radius: 3px;
    }

    .conversation-empty {
        height: 100%;
        min-height: 300px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        color: #999;
    }

    .conversation-empty i {
        font-size: 42px;
        margin-bottom: 12px;
    }

    .conversation-footer {
        padding: 16px 18px;
    }

    .message-input {
        resize: vertical;
        min-height: 55px;
        max-height: 160px;
        border-radius: 8px;
    }

    .send-button {
        min-width: 95px;
    }

    .send-button:disabled {
        cursor: not-allowed;
    }

    @media (max-width: 767.98px) {
        .chat-layout {
            min-height: auto;
        }

        .session-card {
            min-height: auto;
        }

        .session-list {
            max-height: 220px;
        }

        .conversation-card {
            min-height: 65vh;
        }

        .conversation-settings {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .conversation-messages {
            min-height: 300px;
            max-height: 50vh;
            padding: 15px;
        }

        .message-content {
            max-width: 90%;
        }
    }
</style>

<div class="container-fluid">
    <div class="row chat-layout">

        {{-- SIDEBAR DAFTAR SESI --}}
        <div class="col-lg-3 col-md-4 mb-3">
            <div class="card card-outline card-primary session-card">

                <div class="card-header">
                    <h3 class="card-title font-weight-bold">
                        <i class="bi bi-clock-history mr-1"></i>
                        Riwayat Chat
                    </h3>
                </div>

                <div class="card-body">
                    <button
                        type="button"
                        class="btn btn-primary btn-block"
                        id="new-session-btn">
                        <i class="bi bi-plus-lg mr-1"></i>
                        Chat Baru
                    </button>

                    <hr>

                    <ul id="session-list" class="session-list">
                        @forelse ($sessions as $session)
                            <li
                                class="chat-session {{ isset($activeSession) && $activeSession->id == $session->id ? 'active' : '' }}"
                                data-id="{{ $session->id }}"
                                data-model="{{ $session->model }}"
                                data-persona="{{ $session->ai_persona_id }}">

                                <a href="{{ route('chat.index', ['session' => $session->id]) }}">
                                    <span class="session-name">
                                        <i class="bi bi-chat-left-text mr-1"></i>
                                        {{ $session->title ?: 'New Chat' }}
                                    </span>

                                    <span class="session-date">
                                        {{ $session->created_at?->format('d M Y, H:i') }}
                                    </span>
                                </a>
                            </li>
                        @empty
                            <li id="empty-session-label" class="text-muted text-center py-3">
                                <i class="bi bi-chat-square-text d-block mb-2"
                                   style="font-size: 28px;"></i>
                                Belum ada percakapan.
                            </li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        {{-- AREA PERCAKAPAN --}}
        <div class="col-lg-9 col-md-8 mb-3">
            <div class="card card-outline card-primary conversation-card">

                {{-- HEADER DAN PENGATURAN --}}
                <div class="card-header conversation-header">
                    <div class="d-flex align-items-center">
                        <div>
                            <h3 class="card-title font-weight-bold" id="session-title">
                                {{ $activeSession->title ?? 'Percakapan Baru' }}
                            </h3>
                            <div class="text-muted small mt-1">
                                Pilih persona dan model AI untuk percakapan.
                            </div>
                        </div>
                    </div>

                    <div class="conversation-settings">

                        {{-- PILIH PERSONA --}}
                        <div>
                            <label for="persona-select" class="setting-label">
                                <i class="bi bi-person-badge mr-1"></i>
                                AI Persona
                            </label>

                            <select id="persona-select" class="form-control">
                                <option value="">Default Assistant</option>

                                @foreach ($personas as $persona)
                                    <option
                                        value="{{ $persona->id }}"
                                        data-description="{{ $persona->description }}"
                                        {{ isset($activeSession) && $activeSession->ai_persona_id == $persona->id ? 'selected' : '' }}>
                                        {{ $persona->name }}
                                    </option>
                                @endforeach
                            </select>

                            <small id="persona-description" class="form-text text-muted">
                                Pilih persona untuk menentukan karakter AI.
                            </small>
                        </div>

                        {{-- PILIH MODEL --}}
                        <div>
                            <label for="model-select" class="setting-label">
                                <i class="bi bi-cpu mr-1"></i>
                                Model AI
                            </label>

                            <select id="model-select" class="form-control">
                                @foreach ($models as $model)
                                    <option
                                        value="{{ $model }}"
                                        {{ isset($activeSession) && $activeSession->model === $model ? 'selected' : '' }}>
                                        {{ $model }}
                                    </option>
                                @endforeach
                            </select>

                            <small class="form-text text-muted">
                                Model Ollama yang digunakan.
                            </small>
                        </div>

                    </div>
                </div>

                {{-- PESAN --}}
                <div id="chat-messages" class="conversation-messages">

                    @if (!isset($activeSession))
                        <div class="conversation-empty" id="empty-chat-placeholder">
                            <i class="bi bi-chat-square-dots"></i>
                            <h5>Mulai Percakapan</h5>
                            <p class="mb-0">
                                Buat chat baru, pilih persona, lalu kirim pesan.
                            </p>
                        </div>
                    @endif

                </div>

                {{-- INPUT PESAN --}}
                <div class="card-footer conversation-footer">
                    <form id="message-form">
                        @csrf

                        <div class="form-group mb-2">
                            <textarea
                                id="message-input"
                                class="form-control message-input"
                                placeholder="Tulis pesan di sini..."
                                rows="2"
                                required></textarea>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="bi bi-info-circle mr-1"></i>
                                Tekan tombol Kirim untuk mengirim pesan.
                            </small>

                            <button
                                type="submit"
                                class="btn btn-primary send-button"
                                id="send-btn">
                                <i class="bi bi-send mr-1"></i>
                                Kirim
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>

    </div>
</div>
@endsection


@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const csrfToken =
        document.querySelector('meta[name="csrf-token"]')?.content ||
        document.querySelector('#message-form input[name="_token"]')?.value ||
        '';

    const chatBaseUrl = @json(url('/chat'));

    const sessionList = document.getElementById('session-list');
    const sessionTitle = document.getElementById('session-title');
    const modelSelect = document.getElementById('model-select');
    const personaSelect = document.getElementById('persona-select');
    const personaDescription = document.getElementById('persona-description');
    const chatMessages = document.getElementById('chat-messages');
    const messageForm = document.getElementById('message-form');
    const messageInput = document.getElementById('message-input');
    const sendBtn = document.getElementById('send-btn');
    const newSessionBtn = document.getElementById('new-session-btn');

    let activeSessionId = @json($activeSession->id ?? null);


    // REQUEST KE LARAVEL
    async function request(url, options = {}) {

        const response = await fetch(url, {
            ...options,
            headers: {
                'Accept': 'application/json',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                ...(options.headers || {})
            }
        });

        const contentType = response.headers.get('content-type') || '';

        let data;

        if (contentType.includes('application/json')) {
            data = await response.json();
        } else {
            data = await response.text();
        }

        if (!response.ok) {
            const errorMessage = typeof data === 'object'
                ? (data.message || data.error || `HTTP ${response.status}`)
                : `HTTP ${response.status}: ${data}`;

            throw new Error(errorMessage);
        }

        if (typeof data !== 'object' || data === null) {
            throw new Error('Respons server bukan JSON yang valid.');
        }

        return data;
    }


    // DESKRIPSI PERSONA
    function updatePersonaDescription() {

        const selectedOption = personaSelect.selectedOptions[0];

        const description = selectedOption?.dataset.description;

        personaDescription.textContent = description ||
            'Tidak ada deskripsi persona.';
    }

    personaSelect.addEventListener('change', updatePersonaDescription);


    // TAMPILAN KOSONG
    function showEmptyChat() {

        chatMessages.innerHTML = `
            <div class="conversation-empty" id="empty-chat-placeholder">
                <i class="bi bi-chat-square-dots"></i>
                <h5>Mulai Percakapan</h5>
                <p class="mb-0">
                    Kirim pesan untuk memulai percakapan dengan AI.
                </p>
            </div>
        `;
    }


    // MENAMPILKAN PESAN
    function renderMessage(message) {

        const placeholder = document.getElementById('empty-chat-placeholder');

        if (placeholder) {
            placeholder.remove();
        }

        const isUser = message.role === 'user';

        // Mengambil isi jawaban dari JSON untuk pesan Assistant.
        let displayContent = message.content ?? '';

        if (!isUser) {
            try {
                const parsedContent = JSON.parse(displayContent);

                if (
                    parsedContent &&
                    typeof parsedContent === 'object' &&
                    typeof parsedContent.jawaban === 'string'
                ) {
                    displayContent = parsedContent.jawaban;
                }

            } catch (error) {
                // Jika bukan JSON, tampilkan isi pesan seperti biasa.
                console.warn('Pesan Assistant bukan JSON:', error);
            }
        }

        const messageElement = document.createElement('div');

        messageElement.className = `message-row ${isUser ? 'user' : 'assistant'}`;

        const avatar = document.createElement('div');

        avatar.className = 'message-avatar';
        avatar.innerHTML = isUser
            ? '<i class="bi bi-person"></i>'
            : '<i class="bi bi-robot"></i>';

        const contentWrapper = document.createElement('div');

        contentWrapper.className = 'message-content';

        const heading = document.createElement('div');

        heading.className = 'message-name';
        heading.textContent = isUser ? 'Anda' : 'Assistant';

        const bubble = document.createElement('div');

        bubble.className = 'message-bubble';
        bubble.textContent = displayContent;

        contentWrapper.appendChild(heading);
        contentWrapper.appendChild(bubble);

        messageElement.appendChild(avatar);
        messageElement.appendChild(contentWrapper);

        chatMessages.appendChild(messageElement);
    }


    // MEMBUAT ELEMEN SESI
    function createSessionElement(session) {

        const item = document.createElement('li');

        item.className = 'chat-session';

        item.dataset.id = session.id;
        item.dataset.model = session.model || '';
        item.dataset.persona = session.ai_persona_id || '';

        const link = document.createElement('a');

        link.href = `${chatBaseUrl}?session=${encodeURIComponent(session.id)}`;

        const name = document.createElement('span');

        name.className = 'session-name';
        name.textContent = session.title || 'New Chat';

        const date = document.createElement('span');

        date.className = 'session-date';
        date.textContent = new Date().toLocaleString();

        link.appendChild(name);
        link.appendChild(date);
        item.appendChild(link);

        return item;
    }


    // MEMILIH SESI AKTIF
    function setActiveSession(sessionId) {

        activeSessionId = sessionId;

        document.querySelectorAll('.chat-session').forEach(item => {

            item.classList.toggle(
                'active',
                String(item.dataset.id) === String(sessionId)
            );

        });

        const activeItem = Array.from(
            document.querySelectorAll('.chat-session')
        ).find(item => String(item.dataset.id) === String(sessionId));

        if (activeItem) {

            if (activeItem.dataset.model) {
                modelSelect.value = activeItem.dataset.model;
            }

            personaSelect.value = activeItem.dataset.persona || '';

            updatePersonaDescription();
        }
    }


    // MEMUAT RIWAYAT PESAN
    async function fetchMessages(sessionId) {

        try {

            chatMessages.innerHTML = '';

            const data = await request(
                `${chatBaseUrl}/sessions/${sessionId}/messages`
            );

            if (!Array.isArray(data.messages)) {
                throw new Error('Data riwayat chat tidak valid.');
            }

            if (data.messages.length === 0) {
                showEmptyChat();
                return;
            }

            data.messages.forEach(message => {
                renderMessage(message);
            });

            chatMessages.scrollTop = chatMessages.scrollHeight;

        } catch (error) {

            console.error(error);

            alert('Gagal mengambil riwayat chat: ' + error.message);

        }
    }


    // MEMBUAT SESI BARU
    async function createSession() {

        newSessionBtn.disabled = true;

        try {

            const data = await request(
                `${chatBaseUrl}/sessions`,
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json'
                    },

                    body: JSON.stringify({
                        model: modelSelect.value,
                        ai_persona_id: personaSelect.value || null
                    })
                }
            );

            const emptyLabel = document.getElementById('empty-session-label');

            if (emptyLabel) {
                emptyLabel.remove();
            }

            const item = createSessionElement(data);

            sessionList.prepend(item);

            setActiveSession(data.id);

            sessionTitle.textContent = data.title || 'Percakapan Baru';

            showEmptyChat();

            messageInput.focus();

        } catch (error) {

            console.error(error);

            alert('Gagal membuat chat baru: ' + error.message);

        } finally {

            newSessionBtn.disabled = false;

        }
    }


    // TOMBOL CHAT BARU
    newSessionBtn.addEventListener('click', createSession);


    // MEMILIH SESI DARI DAFTAR
    sessionList.addEventListener('click', async function (event) {

        const item = event.target.closest('.chat-session');

        if (!item) {
            return;
        }

        event.preventDefault();

        const sessionId = item.dataset.id;

        setActiveSession(sessionId);

        const link = item.querySelector('a');
        const name = link?.querySelector('.session-name');

        sessionTitle.textContent = name
            ? name.textContent
            : 'Percakapan Baru';

        await fetchMessages(sessionId);

    });


    // MENGIRIM PESAN
    messageForm.addEventListener('submit', async function (event) {

        event.preventDefault();

        const message = messageInput.value.trim();

        if (!message) {
            return;
        }

        if (!activeSessionId) {
            alert('Buat atau pilih sesi chat terlebih dahulu.');
            return;
        }

        sendBtn.disabled = true;
        messageInput.disabled = true;

        renderMessage({
            role: 'user',
            content: message
        });

        messageInput.value = '';

        chatMessages.scrollTop = chatMessages.scrollHeight;

        try {

            const data = await request(
                `${chatBaseUrl}/sessions/${activeSessionId}/messages`,
                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json'
                    },

                    body: JSON.stringify({
                        message: message,
                        model: modelSelect.value
                    })
                }
            );

            // Menampilkan jawaban AI tanpa struktur JSON.
            renderMessage({
                role: 'assistant',
                content: data.assistant_message
            });

            if (data.session_title) {

                sessionTitle.textContent = data.session_title;

                const activeItem = Array.from(
                    document.querySelectorAll('.chat-session')
                ).find(item =>
                    String(item.dataset.id) === String(activeSessionId)
                );

                if (activeItem) {

                    const name = activeItem.querySelector('.session-name');

                    if (name) {
                        name.textContent = data.session_title;
                    }
                }
            }

            chatMessages.scrollTop = chatMessages.scrollHeight;

        } catch (error) {

            console.error(error);

            alert('Gagal mengirim pesan: ' + error.message);

        } finally {

            sendBtn.disabled = false;
            messageInput.disabled = false;
            messageInput.focus();

        }
    });


    // INISIALISASI
    async function initializeSessions() {

        updatePersonaDescription();

        if (activeSessionId) {

            setActiveSession(activeSessionId);

            const activeItem = Array.from(
                document.querySelectorAll('.chat-session')
            ).find(item =>
                String(item.dataset.id) === String(activeSessionId)
            );

            if (activeItem) {

                const name = activeItem.querySelector('.session-name');

                sessionTitle.textContent = name
                    ? name.textContent
                    : 'Percakapan Baru';
            }

            await fetchMessages(activeSessionId);

        } else {

            showEmptyChat();

        }
    }

    initializeSessions();

});
</script>
@endsection

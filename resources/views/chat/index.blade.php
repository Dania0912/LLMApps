@extends('adminlte::page')

@section('title', 'AI Chat')

@section('content_header')
    <h1>AI Chat</h1>
@endsection

@section('content')
<div class="row">
    {{-- Daftar Chat Sessions --}}
    <div class="col-md-4 col-lg-3">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title">Chat Sessions</h3>
            </div>

            <div class="card-body">
                <button
                    type="button"
                    class="btn btn-primary w-100"
                    id="new-session-btn">
                    + Chat Baru
                </button>

                <ul id="session-list" class="list-unstyled mt-3">

                    @forelse ($sessions as $session)
                        <li
                            class="chat-session mb-3 {{ isset($activeSession) && $activeSession->id == $session->id ? 'active' : '' }}"
                            data-id="{{ $session->id }}"
                            data-model="{{ $session->model }}">

                            <a
                                href="{{ route('chat.index', ['session' => $session->id]) }}"
                                class="d-block">
                                {{ $session->title ?: 'New Chat' }}
                            </a>

                            <small class="text-muted">
                                {{ $session->created_at?->format('d M Y H:i') }}
                            </small>
                        </li>
                    @empty
                        <li id="empty-session-label" class="text-muted">
                            Belum ada sesi chat.
                        </li>
                    @endforelse

                </ul>
            </div>
        </div>
    </div>

    {{-- Area Chat --}}
    <div class="col-md-8 col-lg-9">
        <div class="card card-primary card-outline">

            <div class="card-header">
                <h3 class="card-title" id="session-title">
                    {{ $activeSession->title ?? 'New Chat' }}
                </h3>

                <select id="model-select" class="form-control mt-2">
                    @foreach ($models as $model)
                        <option
                            value="{{ $model }}"
                            {{ isset($activeSession) && $activeSession->model === $model ? 'selected' : '' }}>
                            {{ $model }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div
                id="chat-messages"
                class="card-body"
                style="max-height: 400px; overflow-y: auto; white-space: pre-wrap;">
            </div>

            <div class="card-footer">
                <form id="message-form">
                    @csrf

                    <textarea
                        id="message-input"
                        class="form-control"
                        placeholder="Type a message..."
                        rows="3"
                        required></textarea>

                    <button
                        type="submit"
                        class="btn btn-primary mt-2"
                        id="send-btn">
                        Send
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>
@endsection


@section('js')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // Elemen HTML
    const csrfToken =
        document.querySelector('meta[name="csrf-token"]')?.content ||
        document.querySelector('#message-form input[name="_token"]')?.value ||
        '';

    const chatBaseUrl = @json(url('/chat'));

    const sessionList = document.getElementById('session-list');
    const sessionTitle = document.getElementById('session-title');
    const modelSelect = document.getElementById('model-select');
    const chatMessages = document.getElementById('chat-messages');
    const messageForm = document.getElementById('message-form');
    const messageInput = document.getElementById('message-input');
    const sendBtn = document.getElementById('send-btn');
    const newSessionBtn = document.getElementById('new-session-btn');

    let activeSessionId = @json($activeSession->id ?? null);


    // Request ke Laravel
    async function request(url, options = {}) {

        const response = await fetch(url, {
            ...options,

            headers: {
                'Accept': 'application/json',

                ...(csrfToken
                    ? { 'X-CSRF-TOKEN': csrfToken }
                    : {}),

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


    // Menampilkan pesan
    function renderMessage(message) {

        const messageElement = document.createElement('div');

        messageElement.className = 'user-box mb-3';

        const heading = document.createElement('h5');

        heading.textContent =
            message.role === 'user' ? 'You' : 'Assistant';

        const content = document.createElement('p');

        content.textContent = message.content ?? '';

        messageElement.appendChild(heading);
        messageElement.appendChild(content);

        chatMessages.appendChild(messageElement);
    }


    // Membuat elemen sesi baru
    function createSessionElement(session) {

        const item = document.createElement('li');

        item.className = 'chat-session mb-3';

        item.dataset.id = session.id;
        item.dataset.model = session.model || '';

        const link = document.createElement('a');

        link.href =
            `${chatBaseUrl}?session=${encodeURIComponent(session.id)}`;

        link.className = 'd-block';

        link.textContent = session.title || 'New Chat';

        const time = document.createElement('small');

        time.className = 'text-muted';

        time.textContent = session.created_at
            ? new Date(session.created_at).toLocaleString()
            : new Date().toLocaleString();

        item.appendChild(link);
        item.appendChild(time);

        return item;
    }


    // Memilih sesi aktif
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

        if (activeItem && activeItem.dataset.model) {

            modelSelect.value = activeItem.dataset.model;

        }
    }


    // Mengambil riwayat pesan
    async function fetchMessages(sessionId) {

        try {

            chatMessages.innerHTML = '';

            const data = await request(
                `${chatBaseUrl}/sessions/${sessionId}/messages`
            );

            if (!Array.isArray(data.messages)) {
                throw new Error('Data riwayat chat tidak valid.');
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


    // Membuat sesi chat baru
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
                        model: modelSelect.value
                    })
                }
            );

            // Hapus pesan sesi kosong
            const emptyLabel = document.getElementById('empty-session-label');

            if (emptyLabel) {
                emptyLabel.remove();
            }

            // Tambahkan sesi baru ke daftar
            const item = createSessionElement(data);

            sessionList.prepend(item);

            // Aktifkan sesi baru
            setActiveSession(data.id);

            sessionTitle.textContent = data.title || 'New Chat';

            chatMessages.innerHTML = '';

            messageInput.focus();

        } catch (error) {

            console.error(error);

            alert('Gagal membuat chat baru: ' + error.message);

        } finally {

            newSessionBtn.disabled = false;

        }
    }


    // Tombol Chat Baru
    newSessionBtn.addEventListener('click', createSession);


    // Memilih sesi dari daftar
    sessionList.addEventListener('click', async function (event) {

        const item = event.target.closest('.chat-session');

        if (!item) {
            return;
        }

        event.preventDefault();

        const sessionId = item.dataset.id;

        setActiveSession(sessionId);

        const link = item.querySelector('a');

        sessionTitle.textContent = link
            ? link.textContent
            : 'New Chat';

        await fetchMessages(sessionId);

    });


    // Mengirim pesan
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

        // Tampilkan pesan pengguna
        renderMessage({
            role: 'user',
            content: message
        });

        messageInput.value = '';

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

            // Tampilkan jawaban AI
            renderMessage({
                role: 'assistant',
                content: data.assistant_message
            });

            // Perbarui judul sesi jika berubah
            if (data.session_title) {

                sessionTitle.textContent = data.session_title;

                const activeItem = Array.from(
                    document.querySelectorAll('.chat-session')
                ).find(item =>
                    String(item.dataset.id) === String(activeSessionId)
                );

                if (activeItem) {

                    const link = activeItem.querySelector('a');

                    if (link) {
                        link.textContent = data.session_title;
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


    // Inisialisasi halaman
    async function initializeSessions() {

        if (activeSessionId) {

            setActiveSession(activeSessionId);

            const activeItem = Array.from(
                document.querySelectorAll('.chat-session')
            ).find(item =>
                String(item.dataset.id) === String(activeSessionId)
            );

            if (activeItem) {

                const link = activeItem.querySelector('a');

                sessionTitle.textContent = link
                    ? link.textContent
                    : 'New Chat';

            }

            await fetchMessages(activeSessionId);

        }

    }


    initializeSessions();

});
</script>
@endsection
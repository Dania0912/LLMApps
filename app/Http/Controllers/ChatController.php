<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Models\ChatMessage;
use App\Services\OllamaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class ChatController extends Controller
{
    protected $ollamaService;

    public function __construct(OllamaService $ollamaService)
    {
        $this->ollamaService = $ollamaService;
    }

    private function readPromptFile(string $filename): string
    {
        $path = resource_path('views/prompts/' . $filename);

        if (!File::exists($path)) {
            throw new \RuntimeException(
                'File prompt tidak ditemukan: ' . $filename
            );
        }

        return File::get($path);
    }

    public function index()
    {
        $user = Auth::user();

        $sessions = $user->chatSessions()->latest()->get();

        $activeSessionId = request()->input('session');

        $activeSession = $sessions->firstWhere('id', $activeSessionId)
            ?? $sessions->first();

        $models = $this->ollamaService->listModels()
            ?: [config('services.ollama.default_model')];

        $personas = $user->aiPersonas()
            ->orderBy('name')
            ->get();

        return view('chat.index', compact(
            'sessions',
            'activeSession',
            'models',
            'personas'
        ));
    }

    /**
     * Membuat sesi chat baru.
     */
    public function storeSession(Request $request)
    {
        $validatedData = $request->validate([
            'model' => 'nullable|string|max:100',
            'ai_persona_id' => 'nullable|integer',
        ]);

        $persona = null;

        if (!empty($validatedData['ai_persona_id'])) {
            $persona = Auth::user()->aiPersonas()
                ->find($validatedData['ai_persona_id']);

            abort_unless($persona, 403);
        }

        $systemPrompt = $this->readPromptFile(
            'bank_transfer_system.blade.php'
        );

        $session = ChatSession::create([
            'user_id' => Auth::id(),

            'model' => $persona?->default_model
                ?: ($validatedData['model']
                    ?? config('services.ollama.default_model')),

            'ai_persona_id' => $persona?->id,

            'system_prompt' => $systemPrompt,

            // Parameter pengujian Soal 3.
            'temperature' => 0.0,

            'top_p' => $persona?->top_p ?? 1.0,
            'num_ctx' => $persona?->num_ctx ?? 4096,
            'max_tokens' => $persona?->max_tokens ?? 1024,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $session->id,
                'title' => $session->title,
                'model' => $session->model,
                'ai_persona_id' => $session->ai_persona_id,
            ], 201);
        }

        return redirect()->route('chat.index', [
            'session' => $session->id,
        ]);
    }

    /**
     * Menghapus sesi chat.
     */
    public function destroySession(ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $chatSession->delete();

        return redirect()->route('chat.index');
    }

    /**
     * Mengirim pesan ke Ollama dan menyimpan jawaban JSON.
     */
    public function storeMessage(
        Request $request,
        ChatSession $chatSession
    ) {
        // Memperpanjang batas waktu proses AI.
        ini_set('max_execution_time', '180');
        ini_set('memory_limit', '512M');

        abort_unless($chatSession->user_id === Auth::id(), 403);

        $validatedData = $request->validate([
            'message' => 'required|string|max:10000',
            'model' => 'nullable|string|max:100',
        ]);

        $model = $validatedData['model']
            ?? $chatSession->model
            ?? config('services.ollama.default_model');

        $userMessage = null;

        try {
            // Membaca dokumen pengetahuan.
            $knowledge = $this->readPromptFile(
                'bank_transfer_knowledge.blade.php'
            );

            // Mengambil system prompt dari sesi.
            $systemPrompt = $chatSession->system_prompt
                ?: $this->readPromptFile(
                    'bank_transfer_system.blade.php'
                );

            // Menggabungkan instruksi dan dokumen pengetahuan.
            $completeSystemPrompt = $systemPrompt
                . "\n\n"
                . "DOKUMEN PENGETAHUAN YANG MENJADI SUMBER JAWABAN:\n"
                . $knowledge
                . "\n\n"
                . "Pastikan jawaban hanya berdasarkan dokumen tersebut."
                . " Keluarkan JSON valid tanpa Markdown atau teks tambahan.";

            // Menyimpan pesan pengguna.
            $userMessage = ChatMessage::create([
                'chat_session_id' => $chatSession->id,
                'role' => 'user',
                'content' => $validatedData['message'],
            ]);

            if ($chatSession->title === 'New Chat') {
                $chatSession->update([
                    'title' => substr(
                        $validatedData['message'],
                        0,
                        100
                    ),
                ]);
            }

            // Mengambil riwayat percakapan.
            $history = $chatSession->messages()
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
                ->map(function ($message) {
                    return [
                        'role' => $message->role,
                        'content' => $message->content,
                    ];
                })
                ->all();

            // Menambahkan system prompt di awal percakapan.
            $messages = array_merge(
                [
                    [
                        'role' => 'system',
                        'content' => $completeSystemPrompt,
                    ],
                ],
                $history
            );

            // JSON Schema untuk memastikan struktur jawaban.
            $jsonSchema = [
                'type' => 'object',
                'properties' => [
                    'jawaban' => [
                        'type' => 'string',
                    ],
                    'sumber_ditemukan' => [
                        'type' => 'boolean',
                    ],
                    'tingkat_keyakinan' => [
                        'type' => 'string',
                        'enum' => [
                            'tinggi',
                            'sedang',
                            'rendah',
                        ],
                    ],
                ],
                'required' => [
                    'jawaban',
                    'sumber_ditemukan',
                    'tingkat_keyakinan',
                ],
                'additionalProperties' => false,
            ];

            // Parameter Ollama.
            $options = [
                'temperature' => 0.0,
                'top_p' => $chatSession->top_p ?? 1.0,
                'num_ctx' => $chatSession->num_ctx ?? 4096,
                'max_tokens' => $chatSession->max_tokens ?? 1024,
                'format' => $jsonSchema,
            ];

            // Mengirim percakapan ke Ollama.
            $assistantContent = $this->ollamaService->chat(
                $model,
                $messages,
                $options
            );

            if (
                !is_string($assistantContent)
                || $assistantContent === ''
            ) {
                throw new \RuntimeException(
                    'Ollama mengembalikan jawaban kosong.'
                );
            }

            // Memastikan jawaban merupakan JSON yang valid.
            $decodedResponse = json_decode(
                $assistantContent,
                true
            );

            if (
                !is_array($decodedResponse)
                || !isset($decodedResponse['jawaban'])
                || !array_key_exists(
                    'sumber_ditemukan',
                    $decodedResponse
                )
                || !isset($decodedResponse['tingkat_keyakinan'])
            ) {
                throw new \RuntimeException(
                    'Jawaban Ollama tidak sesuai struktur JSON.'
                );
            }

            // Memastikan tipe dan jumlah properti JSON sesuai.
            if (
                !is_string($decodedResponse['jawaban'])
                || !is_bool($decodedResponse['sumber_ditemukan'])
                || !in_array(
                    $decodedResponse['tingkat_keyakinan'],
                    ['tinggi', 'sedang', 'rendah'],
                    true
                )
                || count($decodedResponse) !== 3
            ) {
                throw new \RuntimeException(
                    'Isi JSON tidak sesuai ketentuan tugas.'
                );
            }

            // Menyimpan jawaban JSON mentah ke database.
            $assistantMessage = ChatMessage::create([
                'chat_session_id' => $chatSession->id,
                'role' => 'assistant',
                'content' => $assistantContent,
            ]);

            return response()->json([
                'user_message' => $userMessage->content,
                'assistant_message' => $assistantMessage->content,
                'session_title' => $chatSession->fresh()->title,
            ], 200);

        } catch (\Exception $e) {
            report($e);

            if ($userMessage) {
                $userMessage->delete();
            }

            return response()->json([
                'error' => 'Gagal memproses pesan.',
                'detail' => $e->getMessage(),
            ], 502);
        }
    }

    /**
     * Mengambil riwayat pesan dalam sesi chat.
     */
    public function getMessages(ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

                return response()->json([
            'messages' => $chatSession->messages()
                ->orderBy('created_at')
                ->orderBy('id')
                ->get([
                    'id',
                    'role',
                    'content',
                    'created_at',
                ]),
        ]);
    }
}
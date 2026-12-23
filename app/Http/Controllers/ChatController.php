<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Models\ChatMessage;
use App\Services\OllamaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    protected $ollamaService;

    public function __construct(OllamaService $ollamaService)
    {
        $this->ollamaService = $ollamaService;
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

        return view('chat.index', compact(
            'sessions',
            'activeSession',
            'models'
        ));
    }

    public function storeSession(Request $request)
{
    $validatedData = $request->validate([
        'model' => 'nullable|string|max:100',
    ]);

    $session = ChatSession::create([
        'user_id' => Auth::id(),
        'model' => $validatedData['model']
            ?? config('services.ollama.default_model'),
    ]);

    if ($request->expectsJson()) {
        return response()->json([
            'id' => $session->id,
            'title' => $session->title,
            'model' => $session->model,
        ], 201);
    }

    return redirect()->route('chat.index', [
        'session' => $session->id,
    ]);
}

    public function destroySession(ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $chatSession->delete();

        return redirect()->route('chat.index');
    }

    public function storeMessage(Request $request, ChatSession $chatSession)
    {
        abort_unless($chatSession->user_id === Auth::id(), 403);

        $validatedData = $request->validate([
            'message' => 'required|string|max:10000',
            'model' => 'nullable|string|max:100',
        ]);

        $model = $validatedData['model']
            ?? $chatSession->model
            ?? config('services.ollama.default_model');

        $userMessage = ChatMessage::create([
            'chat_session_id' => $chatSession->id,
            'role' => 'user',
            'content' => $validatedData['message'],
        ]);

        if ($chatSession->title === 'New Chat') {
            $chatSession->update([
                'title' => substr($validatedData['message'], 0, 100),
            ]);
        }

        try {
            $messages = $chatSession->messages()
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

            $response = $this->ollamaService->chat($model, $messages);

            $assistantContent = $response['message']['content'] ?? null;

            if (!is_string($assistantContent) || $assistantContent === '') {
                throw new \RuntimeException(
                    'Ollama returned an invalid response.'
                );
            }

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

            $userMessage->delete();

            return response()->json([
                'error' => 'Ollama service is not available at the moment.',
            ], 502);
        }
    }

    public function getMessages(ChatSession $chatSession)
{
    abort_unless($chatSession->user_id === Auth::id(), 403);

    return response()->json([
        'messages' => $chatSession->messages()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'role', 'content', 'created_at']),
    ]);
}
}
<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_guest_is_redirect_to_login()
    {
        $response = $this->get('/chat');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_chat_with_models()
    {
        $user = $this->createUser();
        $this->actingAs($user);

        Http::fake([
            'api/tags' => Http::response([
                'tags' => ['qwen2.5-coder:7b', 'llama3.2:3b'],
            ]),
        ]);

        $response = $this->get('/chat');
        $response->assertStatus(200);
        $response->assertViewHas('models', ['qwen2.5-coder:7b', 'llama3.2:3b']);
    }

    public function test_authenticated_user_can_create_session()
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $response = $this->post('/chat/sessions', [
            'model' => 'qwen2.5-coder:7b',
        ]);

        $response->assertRedirect('/chat');
        $this->assertDatabaseHas('chat_sessions', [
            'user_id' => $user->id,
            'title' => 'New Chat',
            'model' => 'qwen2.5-coder:7b',
        ]);
    }

    public function test_authenticated_user_can_send_message()
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $session = $this->createChatSession($user, 'qwen2.5-coder:7b');

        Http::fake([
            'api/chat' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => 'Hello! How can I assist you today?',
                    ],
                ]],
            ], 200),
        ]);

        $response = $this->post('/chat/sessions/' . $session->id . '/messages', [
            'message' => 'Hi there!',
        ]);

        $response->assertJson([
            'user_message' => 'Hi there!',
            'assistant_message' => 'Hello! How can I assist you today?',
            'session_title' => 'New Chat',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'user',
            'content' => 'Hi there!',
        ]);
        $this->assertDatabaseHas('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'assistant',
            'content' => 'Hello! How can I assist you today?',
        ]);
    }

    public function test_authenticated_user_cannot_send_message_to_other_user_session()
    {
        $user1 = $this->createUser();
        $user2 = $this->createUser();
        $session = $this->createChatSession($user2, 'qwen2.5-coder:7b');

        $response = $this->actingAs($user1)->post('/chat/sessions/' . $session->id . '/messages', [
            'message' => 'Hi there!',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'user',
            'content' => 'Hi there!',
        ]);
    }

    public function test_authenticated_user_can_delete_session()
    {
        $user = $this->createUser();
        $session = $this->createChatSession($user, 'qwen2.5-coder:7b');

        $response = $this->actingAs($user)->delete('/chat/sessions/' . $session->id);

        $response->assertRedirect('/chat');
        $this->assertDatabaseMissing('chat_sessions', [
            'id' => $session->id,
        ]);
    }

    public function test_authenticated_user_cannot_delete_other_user_session()
    {
        $user1 = $this->createUser();
        $user2 = $this->createUser();
        $session = $this->createChatSession($user2, 'qwen2.5-coder:7b');

        $response = $this->actingAs($user1)->delete('/chat/sessions/' . $session->id);

        $response->assertStatus(403);
        $this->assertDatabaseHas('chat_sessions', [
            'id' => $session->id,
        ]);
    }

    public function test_authenticated_user_can_handle_ollama_failure()
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $session = $this->createChatSession($user, 'qwen2.5-coder:7b');

        Http::fake([
            'api/chat' => Http::response([], 502),
        ]);

        $response = $this->post('/chat/sessions/' . $session->id . '/messages', [
            'message' => 'Hi there!',
        ]);

        $response->assertStatus(502);
        $this->assertDatabaseMissing('chat_messages', [
            'chat_session_id' => $session->id,
            'role' => 'assistant',
        ]);
    }

    protected function createUser()
    {
        return User::factory()->create();
    }

    protected function createChatSession(User $user, $model)
    {
        return $user->chatSessions()->create([
            'title' => 'New Chat',
            'model' => $model,
        ]);
    }
}
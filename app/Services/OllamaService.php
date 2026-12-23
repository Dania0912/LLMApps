<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OllamaService
{
    protected $baseUrl;
    protected $defaultModel;
    protected $timeout;

    public function __construct()
    {
        $this->baseUrl = config('services.ollama.base_url');
        $this->defaultModel = config('services.ollama.default_model');
        $this->timeout = config('services.ollama.timeout', 120);
    }

    /**
     * Mengambil daftar model yang tersedia dari Ollama.
     */
    public function listModels()
    {
        try {
            $response = Http::timeout(5)
                ->get($this->baseUrl . '/api/tags');

            if (!$response->successful()) {
                return [];
            }

            $models = $response->json('models', []);

            return collect($models)
                ->pluck('name')
                ->filter(fn ($name) => is_string($name))
                ->reject(fn ($name) => str_contains($name, 'embed'))
                ->values()
                ->all();

        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * Mengirim percakapan ke Ollama dan menerima respons AI.
     */
    public function chat(string $model, array $messages)
    {
        try {
            $response = Http::timeout($this->timeout)
                ->post($this->baseUrl . '/api/chat', [
                    'model' => $model,
                    'messages' => $messages,
                    'stream' => false,
                ]);

            if (!$response->successful()) {
                throw new \RuntimeException(
                    'Ollama returned HTTP status ' . $response->status()
                );
            }

            return $response->json();

        } catch (\Exception $e) {
            throw new \RuntimeException(
                'Failed to communicate with Ollama service: ' . $e->getMessage(),
                502,
                $e
            );
        }
    }
}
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
     * Mengirim percakapan ke Ollama dengan pengaturan persona
     * dan format respons yang dapat ditentukan.
     */
    public function chat(
        string $model,
        array $messages,
        array $options = []
    ): string {
        $filteredOptions = [];

        if (isset($options['temperature'])) {
            $filteredOptions['temperature'] = $options['temperature'];
        }

        if (isset($options['top_p'])) {
            $filteredOptions['top_p'] = $options['top_p'];
        }

        if (isset($options['num_ctx'])) {
            $filteredOptions['num_ctx'] = $options['num_ctx'];
        }

        if (isset($options['max_tokens'])) {
            $filteredOptions['num_predict'] = $options['max_tokens'];
        }

        try {
            $payload = [
                'model' => $model,
                'messages' => $messages,
                'stream' => false,
            ];

            // Mengatur format respons Ollama, misalnya JSON.
            if (isset($options['format'])) {
                $payload['format'] = $options['format'];
            }

            // Opsi parameter hanya dikirim jika tersedia.
            if (!empty($filteredOptions)) {
                $payload['options'] = $filteredOptions;
            }

            $response = Http::timeout($this->timeout)
                ->post($this->baseUrl . '/api/chat', $payload);

            if (!$response->successful()) {
                throw new \RuntimeException(
                    'Ollama returned HTTP status ' . $response->status()
                );
            }

            $content = $response->json('message.content');

            if (!is_string($content) || $content === '') {
                throw new \RuntimeException(
                    'Invalid response format from Ollama.'
                );
            }

            return $content;

        } catch (\Exception $e) {
            throw new \RuntimeException(
                'Failed to communicate with Ollama service: '
                . $e->getMessage(),
                502,
                $e
            );
        }
    }
}
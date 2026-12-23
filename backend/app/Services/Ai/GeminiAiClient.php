<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class GeminiAiClient
{
    public function isConfigured(): bool
    {
        return $this->getApiKey() !== '';
    }

    public function getModelName(): string
    {
        $model = trim((string) config('services.gemini.model', 'gemini-2.5-flash'));

        return $model !== '' ? $model : 'gemini-2.5-flash';
    }

    /**
     * @param  array<string, mixed>  $responseSchema
     * @return array<string, mixed>
     */
    public function generateStructuredJson(
        string $systemInstruction,
        string $userPrompt,
        array $responseSchema,
    ): array {
        $apiKey = $this->getApiKey();
        if ($apiKey === '') {
            throw new AiProviderException('api_key_not_configured', 'Gemini API key is not configured.');
        }

        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $model = $this->getModelName();
        $timeout = max(3, (int) config('services.gemini.timeout', 12));

        $endpoint = "{$baseUrl}/models/{$model}:generateContent";

        try {
            $response = Http::timeout($timeout)
                ->connectTimeout(min(5, $timeout))
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->acceptJson()
                ->asJson()
                ->post($endpoint, [
                    'systemInstruction' => [
                        'parts' => [
                            ['text' => $systemInstruction],
                        ],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $userPrompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.2,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => $responseSchema,
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new AiProviderException('provider_unavailable', 'Unable to reach Gemini API.', $exception);
        }

        if ($response->status() === 429) {
            throw new AiProviderException('provider_rate_limited', 'Gemini API rate limit exceeded.');
        }

        if (! $response->successful()) {
            throw new AiProviderException('provider_unavailable', 'Gemini API returned HTTP '.$response->status().'.');
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new AiProviderException('invalid_schema', 'Gemini API returned empty content.');
        }

        $decoded = json_decode(trim($text), true);
        if (! is_array($decoded)) {
            throw new AiProviderException('invalid_schema', 'Gemini API returned non-JSON content.');
        }

        return $decoded;
    }

    private function getApiKey(): string
    {
        return trim((string) config('services.gemini.api_key', ''));
    }
}

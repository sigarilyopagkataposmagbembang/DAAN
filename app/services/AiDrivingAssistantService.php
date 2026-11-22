<?php

declare(strict_types=1);

namespace Daan\Services;

final class AiDrivingAssistantService
{
    public function respond(string $message, array $history, array $sources, ?array $documentContext = null): array
    {
        $apiKey = trim((string) ($_ENV['AI_API_KEY'] ?? getenv('AI_API_KEY') ?: ''));
        $baseUrl = rtrim((string) ($_ENV['AI_BASE_URL'] ?? getenv('AI_BASE_URL') ?: 'https://api.openai.com/v1'), '/');
        $model = trim((string) ($_ENV['AI_MODEL'] ?? getenv('AI_MODEL') ?: ''));
        if ($apiKey === '' || $model === '') {
            return [
                'content' => "I am not currently connected to an AI provider. DAAN can still help you use verified official sources, but this answer cannot be generated without the configured AI service.\n\nPlease configure AI_API_KEY and AI_MODEL in the server environment.",
                'sources' => $sources,
                'provider_available' => false,
            ];
        }

        $system = "You are DAAN AI, an educational Philippine driving assistant. "
            . "Never claim to be an LTO representative, authenticate documents, guarantee approvals, or invent policies, fees, penalties, deadlines, or requirements. "
            . "Distinguish educational information from official legal requirements. "
            . "Use only the supplied verified knowledge for regulatory claims. "
            . "If information is missing or time-sensitive, say it must be confirmed with the official LTO or another appropriate government office. "
            . "Respond in clear beginner-friendly English or Filipino based on the user's language.";

        $contextParts = [];
        foreach ($sources as $source) {
            $contextParts[] = "[Source: "
                . trim((string) ($source['title'] ?? 'Verified government source'))
                . ' | ' . trim((string) ($source['organization'] ?? ''))
                . ' | ' . trim((string) ($source['source_url'] ?? ''))
                . "]\n"
                . mb_substr((string) ($source['chunk_content'] ?? $source['content'] ?? ''), 0, 2500);
        }
        if ($documentContext !== null) {
            $contextParts[] = "Confirmed/user-reviewed OCR information: "
                . json_encode($documentContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if ($contextParts !== []) {
            $system .= "\n\nVerified context:\n" . implode("\n\n", $contextParts);
        } else {
            $system .= "\n\nNo verified source was retrieved. State this limitation and do not invent current regulatory information.";
        }

        $messages = [['role' => 'system', 'content' => $system]];
        foreach (array_slice($history, -12) as $item) {
            $role = ($item['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
            $messages[] = ['role' => $role, 'content' => mb_substr((string) ($item['message_content'] ?? ''), 0, 3000)];
        }
        $messages[] = ['role' => 'user', 'content' => mb_substr($message, 0, 3000)];

        $payload = json_encode([
            'model' => $model,
            'messages' => $messages,
            'temperature' => 0.2,
        ], JSON_UNESCAPED_UNICODE);
        if (!is_string($payload)) {
            throw new \RuntimeException('The AI request could not be encoded.');
        }

        $timeout = max(5, (int) ($_ENV['AI_REQUEST_TIMEOUT'] ?? getenv('AI_REQUEST_TIMEOUT') ?: 30));
        $response = null;
        $httpCode = 0;
        $curlError = '';

        if (function_exists('curl_init')) {
            $curl = curl_init($baseUrl . '/chat/completions');
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer ' . $apiKey,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
            ]);
            $response = curl_exec($curl);
            $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = (string) curl_error($curl);
            curl_close($curl);
        } else {
            $stream = @file_get_contents($baseUrl . '/chat/completions', false, stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Authorization: Bearer {$apiKey}\r\nContent-Type: application/json\r\n",
                    'content' => $payload,
                    'timeout' => $timeout,
                    'ignore_errors' => true,
                ],
            ]));
            $response = is_string($stream) ? $stream : null;
        }

        if (!is_string($response) || $response === '') {
            return [
                'content' => 'DAAN AI is temporarily unavailable. ' . ($curlError !== '' ? 'The provider could not be reached.' : 'Please try again later.'),
                'sources' => $sources,
                'provider_available' => false,
            ];
        }
        $decoded = json_decode($response, true);
        if (!is_array($decoded) || ($httpCode !== 0 && $httpCode >= 400)) {
            return [
                'content' => 'DAAN AI could not process this request. Please verify the AI provider configuration and try again.',
                'sources' => $sources,
                'provider_available' => false,
            ];
        }
        $content = $decoded['choices'][0]['message']['content'] ?? null;
        if (!is_string($content) || trim($content) === '') {
            return [
                'content' => 'DAAN AI returned an empty response. Please try a more specific question.',
                'sources' => $sources,
                'provider_available' => false,
            ];
        }
        return [
            'content' => mb_substr($content, 0, 20000),
            'sources' => $sources,
            'provider_available' => true,
        ];
    }
}

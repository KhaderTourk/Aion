<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Models\AiRun;
use App\Models\Project;
use Illuminate\Support\Facades\Http;
use Throwable;

final class BlueprintAiService
{
    /**
     * @return array{assistant_message: string, message_log: array<int, array<string, mixed>>}
     */
    public function appendAssistantReply(Project $project, string $userMessage): array
    {
        $conversation = $project->conversation;
        /** @var array<int, array<string, mixed>> $log */
        $log = $conversation?->message_log ?? [];
        $started = microtime(true);

        $log[] = [
            'role' => 'user',
            'content' => $userMessage,
            'ts' => now()->toIso8601String(),
        ];

        $apiKey = config('aion.openai.api_key');
        $reply = 'Blueprint assistant (offline): describe your requirements; an operator will refine the blueprint.';

        if ($apiKey) {
            try {
                $response = Http::withToken($apiKey)
                    ->timeout(120)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model' => config('aion.openai.blueprint_model'),
                        'response_format' => ['type' => 'json_object'],
                        'messages' => [
                            [
                                'role' => 'system',
                                'content' => 'You help clients define technical project requirements. Reply with JSON: {"assistant_message":"...","blueprint_patch":{"summary":"...","requirements":[]}}. Merge requirements as bullet objects with id and text.',
                            ],
                            ...collect($log)->map(fn (array $m): array => [
                                'role' => ($m['role'] ?? '') === 'assistant' ? 'assistant' : 'user',
                                'content' => (string) ($m['content'] ?? ''),
                            ])->all(),
                        ],
                    ]);

                if ($response->successful()) {
                    $json = $response->json();
                    $content = data_get($json, 'choices.0.message.content');
                    $parsed = json_decode((string) $content, true) ?? [];
                    $reply = $parsed['assistant_message'] ?? (string) $content;
                    if (! empty($parsed['blueprint_patch'])) {
                        $merged = array_merge($project->blueprint_data ?? [], $parsed['blueprint_patch']);
                        $project->update(['blueprint_data' => $merged]);
                    }
                    $this->logRun(
                        $project,
                        data_get($json, 'model'),
                        data_get($json, 'usage.prompt_tokens'),
                        data_get($json, 'usage.completion_tokens'),
                        $started
                    );
                }
            } catch (Throwable) {
                // fall through to offline reply
            }
        }

        $log[] = [
            'role' => 'assistant',
            'content' => $reply,
            'ts' => now()->toIso8601String(),
        ];

        if ($conversation) {
            $conversation->update(['message_log' => $log]);
        } else {
            $project->conversation()->create([
                'message_log' => $log,
            ]);
        }

        return [
            'assistant_message' => $reply,
            'message_log' => $log,
        ];
    }

    private function logRun(
        Project $project,
        ?string $model,
        mixed $promptTokens,
        mixed $completionTokens,
        float $startedAt,
    ): void {
        AiRun::query()->create([
            'run_type' => AiRun::TYPE_BLUEPRINT,
            'project_id' => $project->id,
            'model' => $model,
            'prompt_tokens' => is_numeric($promptTokens) ? (int) $promptTokens : null,
            'completion_tokens' => is_numeric($completionTokens) ? (int) $completionTokens : null,
            'latency_ms' => (int) ((microtime(true) - $startedAt) * 1000),
        ]);
    }
}

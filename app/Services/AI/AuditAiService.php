<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Models\AiAudit;
use App\Models\AiRun;
use App\Models\Project;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

final class AuditAiService
{
    public function runAudit(Project $project, int $submissionVersion, string $submissionPayload): AiAudit
    {
        $started = microtime(true);
        $auditorUrl = config('aion.ai_auditor_url');
        $report = $this->defaultReport($submissionPayload);
        $model = 'local-stub';

        if ($auditorUrl) {
            try {
                $req = Http::timeout(180)->acceptJson();
                $token = config('aion.ai_auditor_token');
                if ($token) {
                    $req = $req->withToken($token);
                }
                $response = $req->post(rtrim((string) $auditorUrl, '/').'/audit', [
                    'project_id' => $project->id,
                    'submission_version' => $submissionVersion,
                    'submission' => $submissionPayload,
                    'blueprint' => $project->blueprint_data,
                ]);
                if ($response->successful()) {
                    $data = $response->json();
                    if (is_array($data)) {
                        $report = is_array($data['audit_report'] ?? null) ? $data['audit_report'] : $report;
                        $model = is_string($data['model'] ?? null) ? $data['model'] : 'langchain-sidecar';
                    }
                }
            } catch (Throwable) {
                // keep stub
            }
        } elseif ($key = config('aion.anthropic.api_key')) {
            try {
                $blueprintJson = json_encode($project->blueprint_data ?? [], JSON_THROW_ON_ERROR);
                $response = Http::withHeaders([
                    'x-api-key' => $key,
                    'anthropic-version' => '2023-06-01',
                ])
                    ->timeout(180)
                    ->post('https://api.anthropic.com/v1/messages', [
                        'model' => config('aion.anthropic.audit_model'),
                        'max_tokens' => 4096,
                        'messages' => [
                            [
                                'role' => 'user',
                                'content' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'Audit this submission against the blueprint. Return JSON only: {"summary":"...","issues":[{"severity":"high|medium|low","detail":"..."}],"quality_score":0-100,"is_passed":true|false}.\nBlueprint: '
                                            .$blueprintJson
                                            ."\nSubmission:\n".$submissionPayload,
                                    ],
                                ],
                            ],
                        ],
                    ]);
                if ($response->successful()) {
                    $text = collect(data_get($response->json(), 'content', []))
                        ->where('type', 'text')
                        ->pluck('text')
                        ->implode("\n");
                    $parsed = json_decode((string) $text, true);
                    if (is_array($parsed)) {
                        $report = $parsed;
                        $model = (string) config('aion.anthropic.audit_model');
                    }
                }
            } catch (Throwable) {
                // stub
            }
        }

        $quality = isset($report['quality_score']) ? (float) $report['quality_score'] : 70.0;
        $passed = (bool) ($report['is_passed'] ?? $quality >= 80);

        $audit = AiAudit::query()->create([
            'project_id' => $project->id,
            'submission_version' => $submissionVersion,
            'audit_report' => $report,
            'quality_score' => $quality,
            'is_passed' => $passed,
        ]);

        AiRun::query()->create([
            'run_type' => AiRun::TYPE_AUDIT,
            'project_id' => $project->id,
            'model' => $model,
            'latency_ms' => (int) ((microtime(true) - $started) * 1000),
        ]);

        return $audit;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultReport(string $submissionPayload): array
    {
        return [
            'summary' => 'Stub audit (configure AION_AI_AUDITOR_URL or ANTHROPIC_API_KEY).',
            'issues' => [],
            'quality_score' => 72.5,
            'is_passed' => false,
            'submission_excerpt' => Str::limit($submissionPayload, 500),
        ];
    }
}

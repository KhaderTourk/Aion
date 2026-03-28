<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Exceptions\AiAuditFailedException;
use App\Models\AiAudit;
use App\Models\Project;
use Throwable;

/**
 * Orchestrates blueprint generation and submission auditing for Aion.
 *
 * Full LLM / LangChain integrations are composed inside {@see BlueprintAiService} and {@see AuditAiService}.
 * This facade exposes stable entry points for domain workflows (MVP scaffolding).
 */
final class AiAuditorService
{
    public function __construct(
        private readonly BlueprintAiService $blueprintAi,
        private readonly AuditAiService $auditAi,
    ) {}

    /**
     * Turn a natural-language client brief into a structured technical blueprint (JSON-friendly).
     *
     * In production this will call the configured LLM (e.g. GPT-4o) with guardrails and schema validation.
     * The MVP scaffold returns a minimal structure so callers can type-hint against a stable shape.
     *
     * @param  string  $clientPrompt  Raw user requirements (chat or form text).
     * @return array{
     *     summary: string,
     *     requirements: list<array{id: string, text: string}>,
     *     source: string,
     *     client_prompt_excerpt: string
     * }
     */
    public function generateBlueprint(string $clientPrompt): array
    {
        $trimmed = trim($clientPrompt);
        if ($trimmed === '') {
            throw new AiAuditFailedException('Client prompt must not be empty.');
        }

        // Scaffold: replace with LLM JSON extraction + validation.
        return [
            'summary' => 'Scaffold blueprint: wire generateBlueprint() to your LLM pipeline.',
            'requirements' => [],
            'source' => 'ai_auditor_service.scaffold',
            'client_prompt_excerpt' => mb_substr($trimmed, 0, 500),
        ];
    }

    /**
     * Fetch submission artifacts from {@see $codeUrl}, run the audit pipeline, and persist an {@see AiAudit} row.
     *
     * @param  string  $codeUrl  URL to archive, repo snapshot, or signed storage path (implementation-specific).
     *
     * @throws AiAuditFailedException When the submission cannot be retrieved, parsed, or audited.
     */
    public function evaluateSubmission(Project $project, string $codeUrl): AiAudit
    {
        $codeUrl = trim($codeUrl);
        if ($codeUrl === '') {
            throw new AiAuditFailedException('Code URL must not be empty.');
        }

        $nextVersion = (int) $project->aiAudits()->max('submission_version') + 1;

        // Scaffold: replace with HTTP client / storage fetch of $codeUrl and pass real payload.
        $submissionPayload = sprintf(
            "Submission scaffold (URL not fetched in MVP).\ncodeUrl: %s\nproject: %s",
            $codeUrl,
            $project->id
        );

        try {
            return $this->auditAi->runAudit($project, $nextVersion, $submissionPayload);
        } catch (Throwable $e) {
            throw new AiAuditFailedException(
                'Audit pipeline failed: '.$e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }
}

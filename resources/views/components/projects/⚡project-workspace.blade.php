<?php

use App\Enums\EscrowStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Jobs\RunBlueprintChatJob;
use App\Jobs\RunSubmissionAuditJob;
use App\Models\Project;
use App\Models\User;
use App\Services\AI\BlueprintAiService;
use App\Services\ProjectStateService;
use App\Services\Web3\EscrowSyncService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] class extends Component
{
    public Project $project;

    public string $blueprintMessage = '';

    public string $submissionText = '';

    public string $fundTxHash = '';

    public ?string $freelancerId = null;

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);
        $this->project = $project->load(['escrow', 'conversation', 'aiAudits']);
        $this->freelancerId = $project->freelancer_id;
    }

    public function transitionTo(ProjectStateService $states, string $status): void
    {
        $this->authorize('update', $this->project);
        $to = ProjectStatus::from($status);
        try {
            $states->transition($this->project, $to, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }

    public function startBlueprint(): void
    {
        $this->transitionTo(app(ProjectStateService::class), ProjectStatus::BlueprintPhase->value);
    }

    public function publishHiring(): void
    {
        $this->transitionTo(app(ProjectStateService::class), ProjectStatus::Hiring->value);
    }

    public function saveFreelancer(): void
    {
        $this->authorize('update', $this->project);
        $this->validate([
            'freelancerId' => ['required', 'uuid', 'exists:users,id'],
        ]);
        $user = User::query()->findOrFail($this->freelancerId);
        if ($user->role !== UserRole::Freelancer) {
            throw ValidationException::withMessages(['freelancerId' => 'User must be a freelancer.']);
        }
        $this->project->update(['freelancer_id' => $this->freelancerId]);
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }

    public function markAsInProgress(ProjectStateService $states): void
    {
        $this->authorize('update', $this->project);
        try {
            $states->transition($this->project, ProjectStatus::InProgress, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
        if ($this->project->escrow === null) {
            $this->project->escrow()->create([
                'escrow_status' => EscrowStatus::Pending,
            ]);
            $this->project->load('escrow');
        }
    }

    public function recordDepositTx(): void
    {
        $this->authorize('update', $this->project);
        $this->validate(['fundTxHash' => ['required', 'string', 'max:128']]);
        $escrow = $this->project->escrow;
        if ($escrow === null) {
            throw ValidationException::withMessages(['fundTxHash' => 'No escrow row yet.']);
        }
        $escrow->update(['transaction_hash' => $this->fundTxHash]);
        $this->fundTxHash = '';
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }

    public function syncEscrow(EscrowSyncService $sync): void
    {
        $this->authorize('update', $this->project);
        if ($this->project->escrow) {
            $sync->syncEscrow($this->project->escrow);
        }
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }

    public function markFundedDemo(): void
    {
        $this->authorize('update', $this->project);
        if (! auth()->user()->isAdmin() && ! config('app.debug')) {
            abort(403);
        }
        $escrow = $this->project->escrow;
        if ($escrow === null) {
            return;
        }
        $escrow->update([
            'escrow_status' => EscrowStatus::Funded,
        ]);
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }

    public function goToAuditing(ProjectStateService $states): void
    {
        $this->authorize('update', $this->project);
        $escrow = $this->project->escrow;
        if ($escrow === null || $escrow->escrow_status !== EscrowStatus::Funded) {
            throw ValidationException::withMessages(['status' => 'Fund the escrow before auditing.']);
        }
        $this->transitionTo($states, ProjectStatus::Auditing->value);
    }

    public function dispatchAudit(): void
    {
        $this->authorize('update', $this->project);
        $this->validate(['submissionText' => ['required', 'string', 'min:20']]);
        $version = (int) $this->project->aiAudits()->max('submission_version') + 1;
        RunSubmissionAuditJob::dispatch($this->project->id, $version, $this->submissionText);
        session()->flash('status', 'Audit job queued. Refresh shortly.');
    }

    public function sendBlueprintMessage(): void
    {
        $this->authorize('update', $this->project);
        $this->validate(['blueprintMessage' => ['required', 'string', 'min:3']]);
        RunBlueprintChatJob::dispatch($this->project->id, $this->blueprintMessage);
        $this->blueprintMessage = '';
        session()->flash('status', 'Blueprint reply queued.');
    }

    public function runBlueprintSync(BlueprintAiService $svc): void
    {
        $this->authorize('update', $this->project);
        $this->validate(['blueprintMessage' => ['required', 'string', 'min:3']]);
        $svc->appendAssistantReply($this->project, $this->blueprintMessage);
        $this->blueprintMessage = '';
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }

    public function releaseEscrowAdmin(): void
    {
        $this->authorize('update', $this->project);
        if (! auth()->user()->isAdmin()) {
            abort(403);
        }
        $escrow = $this->project->escrow;
        if ($escrow === null) {
            return;
        }
        $latest = $this->project->aiAudits()->orderByDesc('submission_version')->first();
        if ($latest === null || ! $latest->is_passed) {
            throw ValidationException::withMessages(['escrow' => 'Latest audit must pass before release.']);
        }
        $escrow->update([
            'escrow_status' => EscrowStatus::Released,
        ]);
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }

    public function completeProject(ProjectStateService $states): void
    {
        $this->authorize('update', $this->project);
        try {
            $states->transition($this->project, ProjectStatus::Completed, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }

    public function openDispute(ProjectStateService $states): void
    {
        $this->authorize('update', $this->project);
        try {
            $states->transition($this->project, ProjectStatus::Disputed, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }

    public function resolveDispute(ProjectStateService $states): void
    {
        $this->authorize('update', $this->project);
        try {
            $states->transition($this->project, ProjectStatus::InProgress, auth()->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }
        $this->project = $this->project->fresh()->load(['escrow', 'conversation', 'aiAudits']);
    }
};
?>

@php
    $freelancers = User::query()->where('role', UserRole::Freelancer->value)->orderBy('name')->get();
    $latestAudit = $project->aiAudits()->orderByDesc('submission_version')->first();
    $canComplete = $project->status === \App\Enums\ProjectStatus::Auditing
        && $latestAudit
        && $latestAudit->is_passed
        && (
            ($project->escrow && $project->escrow->escrow_status === \App\Enums\EscrowStatus::Released)
            || config('aion.escrow.allow_complete_without_escrow')
        );
@endphp
<div class="space-y-8" @if(session('status')) wire:poll.5s @endif>
    <a href="{{ route('dashboard') }}" wire:navigate class="text-sm text-indigo-400 hover:text-indigo-300">&larr; Dashboard</a>

    <header class="border-b border-slate-800 pb-6">
        <p class="text-xs uppercase tracking-widest text-slate-500">Project</p>
        <h1 class="text-3xl font-semibold text-white">{{ $project->title }}</h1>
        <p class="mt-2 text-slate-400">Status: <span class="font-mono text-indigo-300">{{ $project->status->value }}</span>
            · Budget {{ $project->budget }} USDC</p>
        @if (session('status'))
            <p class="mt-3 rounded-lg bg-indigo-900/40 px-3 py-2 text-sm text-indigo-200">{{ session('status') }}</p>
        @endif
        @error('status') <p class="mt-2 text-sm text-rose-400">{{ $message }}</p> @enderror
    </header>

    <section class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/40 p-6">
            <h2 class="text-lg font-medium text-white">Lifecycle</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @if ($project->status === \App\Enums\ProjectStatus::Draft)
                    <button type="button" wire:click="startBlueprint"
                            class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white hover:bg-slate-700">Start blueprint phase</button>
                @endif
                @if ($project->status === \App\Enums\ProjectStatus::BlueprintPhase)
                    <button type="button" wire:click="publishHiring"
                            class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white hover:bg-slate-700">Publish for hiring</button>
                @endif
                @if ($project->status === \App\Enums\ProjectStatus::Hiring)
                    <div class="w-full space-y-2">
                        <label class="text-sm text-slate-400">Freelancer</label>
                        <select wire:model="freelancerId" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white">
                            <option value="">— Select —</option>
                            @foreach ($freelancers as $f)
                                <option value="{{ $f->id }}">{{ $f->name }} ({{ $f->email }})</option>
                            @endforeach
                        </select>
                        @error('freelancerId') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
                        <button type="button" wire:click="saveFreelancer"
                                class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white hover:bg-slate-700">Save freelancer</button>
                        <button type="button" wire:click="markAsInProgress"
                                class="rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-500">Start work (in progress)</button>
                    </div>
                @endif
                @if ($project->status === \App\Enums\ProjectStatus::InProgress)
                    <button type="button" wire:click="openDispute"
                            class="rounded-lg border border-rose-900/50 bg-rose-950/40 px-3 py-2 text-sm text-rose-200 hover:bg-rose-950">Open dispute</button>
                @endif
                @if ($project->status === \App\Enums\ProjectStatus::Auditing && auth()->user()->isAdmin())
                    <button type="button" wire:click="releaseEscrowAdmin"
                            class="rounded-lg bg-emerald-700 px-3 py-2 text-sm text-white hover:bg-emerald-600">Release escrow (admin)</button>
                @endif
                @if ($canComplete)
                    <button type="button" wire:click="completeProject"
                            class="rounded-lg border border-emerald-700 px-3 py-2 text-sm text-emerald-200 hover:bg-emerald-950/50">Mark completed</button>
                @endif
                @if ($project->status === \App\Enums\ProjectStatus::Disputed && auth()->user()->isAdmin())
                    <button type="button" wire:click="resolveDispute"
                            class="rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white hover:bg-indigo-500">Resolve → in progress</button>
                @endif
            </div>
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/40 p-6">
            <h2 class="text-lg font-medium text-white">Escrow</h2>
            @if ($project->escrow)
                <dl class="mt-3 space-y-2 text-sm text-slate-300">
                    <div><dt class="text-slate-500">Status</dt><dd class="font-mono">{{ $project->escrow->escrow_status->value }}</dd></div>
                    @if ($project->escrow->smart_contract_address)
                        <div><dt class="text-slate-500">Contract</dt><dd class="break-all text-xs font-mono">{{ $project->escrow->smart_contract_address }}</dd></div>
                    @endif
                    @if ($project->escrow->transaction_hash)
                        <div><dt class="text-slate-500">Transaction</dt><dd class="break-all text-xs font-mono">{{ $project->escrow->transaction_hash }}</dd></div>
                    @endif
                </dl>
                @if ($project->status === \App\Enums\ProjectStatus::InProgress || $project->status === \App\Enums\ProjectStatus::Auditing)
                    <div class="mt-4 space-y-2">
                        <input wire:model="fundTxHash" type="text" placeholder="0x deposit tx hash"
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white" />
                        @error('fundTxHash') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click="recordDepositTx" class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white">Save TX</button>
                            <button type="button" wire:click="syncEscrow" class="rounded-lg border border-slate-600 px-3 py-2 text-sm text-slate-200">Sync from RPC</button>
                            @if (auth()->user()->isAdmin() || config('app.debug'))
                                <button type="button" wire:click="markFundedDemo" class="rounded-lg border border-amber-700 px-3 py-2 text-sm text-amber-200">Mark funded (demo)</button>
                            @endif
                            <button type="button" wire:click="goToAuditing" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white">Move to auditing</button>
                        </div>
                    </div>
                @endif
            @else
                <p class="mt-2 text-slate-500">No escrow until work starts.</p>
            @endif
        </div>
    </section>

    @if ($project->status === \App\Enums\ProjectStatus::BlueprintPhase)
        <section class="rounded-2xl border border-slate-800 bg-slate-900/40 p-6">
            <h2 class="text-lg font-medium text-white">Blueprint assistant (GPT-4o path)</h2>
            <p class="mt-1 text-sm text-slate-500">Queues a job if workers run; or use instant (sync) below.</p>
            <textarea wire:model="blueprintMessage" rows="3" placeholder="Describe what you need built..."
                      class="mt-3 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white"></textarea>
            @error('blueprintMessage') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
            <div class="mt-2 flex flex-wrap gap-2">
                <button type="button" wire:click="sendBlueprintMessage" class="rounded-lg bg-slate-800 px-3 py-2 text-sm text-white">Queue reply</button>
                <button type="button" wire:click="runBlueprintSync" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white">Run sync (no queue)</button>
            </div>
            <div class="mt-4 max-h-64 overflow-y-auto rounded-lg border border-slate-800 bg-slate-950/50 p-3 text-sm text-slate-300">
                @forelse (($project->conversation?->message_log ?? []) as $m)
                    <div class="mb-2"><span class="text-indigo-400">{{ $m['role'] ?? '?' }}</span>: {{ $m['content'] ?? '' }}</div>
                @empty
                    <p class="text-slate-500">No messages yet.</p>
                @endforelse
            </div>
            @if ($project->blueprint_data)
                <pre class="mt-4 overflow-x-auto rounded-lg bg-black/40 p-3 text-xs text-slate-400">{{ json_encode($project->blueprint_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
            @endif
        </section>
    @endif

    @if (in_array($project->status, [\App\Enums\ProjectStatus::InProgress, \App\Enums\ProjectStatus::Auditing], true))
        <section class="rounded-2xl border border-slate-800 bg-slate-900/40 p-6">
            <h2 class="text-lg font-medium text-white">Submission &amp; AI audit (Claude / LangChain sidecar)</h2>
            <textarea wire:model="submissionText" rows="6" placeholder="Paste deliverable description or code excerpt..."
                      class="mt-3 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white"></textarea>
            @error('submissionText') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
            <button type="button" wire:click="dispatchAudit" class="mt-2 rounded-lg bg-indigo-600 px-3 py-2 text-sm text-white">Queue audit</button>
            <ul class="mt-4 space-y-3">
                @foreach ($project->aiAudits()->orderBy('submission_version')->get() as $audit)
                    <li class="rounded-lg border border-slate-800 bg-slate-950/60 p-3 text-sm">
                        <span class="font-mono text-indigo-300">v{{ $audit->submission_version }}</span>
                        score {{ $audit->quality_score ?? '—' }}
                        @if ($audit->is_passed) <span class="text-emerald-400">passed</span> @else <span class="text-rose-400">failed</span> @endif
                        <pre class="mt-2 max-h-40 overflow-auto text-xs text-slate-400">{{ json_encode($audit->audit_report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>

<?php

use App\Enums\ProjectStatus;
use App\Models\Project;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('New project')] class extends Component
{
    public string $title = '';

    public string $description = '';

    public string $budget = '500';

    public function save(): void
    {
        $this->authorize('create', Project::class);

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'budget' => ['required', 'numeric', 'min:1'],
        ]);

        $project = Project::query()->create([
            'client_id' => auth()->id(),
            'title' => $this->title,
            'description' => $this->description,
            'budget' => $this->budget,
            'status' => ProjectStatus::Draft,
        ]);

        $this->redirect(route('projects.show', $project), navigate: true);
    }
};
?>

<div class="mx-auto max-w-2xl space-y-6">
    <a href="{{ route('dashboard') }}" wire:navigate class="text-sm text-indigo-400 hover:text-indigo-300">&larr; Dashboard</a>
    <h1 class="text-2xl font-semibold text-white">New project</h1>
    <form wire:submit="save" class="space-y-4 rounded-2xl border border-slate-800 bg-slate-900/40 p-6">
        <div>
            <label class="mb-1 block text-sm text-slate-400" for="title">Title</label>
            <input wire:model.blur="title" id="title" type="text"
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500" />
            @error('title') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-sm text-slate-400" for="description">Description</label>
            <textarea wire:model.blur="description" id="description" rows="4"
                      class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"></textarea>
        </div>
        <div>
            <label class="mb-1 block text-sm text-slate-400" for="budget">Budget (USDC)</label>
            <input wire:model.blur="budget" id="budget" type="text" inputmode="decimal"
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-white focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500" />
            @error('budget') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <button type="submit"
                class="rounded-lg bg-indigo-600 px-4 py-2.5 font-medium text-white hover:bg-indigo-500">Create</button>
    </form>
</div>

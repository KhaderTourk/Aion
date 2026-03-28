<?php

use App\Models\Project;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Dashboard')] class extends Component {};
?>

@php
    $user = Auth::user();
    $owned = Project::query()->where('client_id', $user->id)->latest()->take(10)->get();
    $assigned = Project::query()->where('freelancer_id', $user->id)->latest()->take(10)->get();
@endphp

<div class="space-y-8">
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6 dark:border-slate-800">
        <div>
            <p class="text-sm uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Aion</p>
            <h1 class="text-3xl font-semibold text-slate-900 dark:text-white">Dashboard</h1>
            <p class="mt-1 text-slate-600 dark:text-slate-400">{{ $user->name }} · {{ $user->role->value }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('projects.create') }}" wire:navigate
               class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">New project</a>
            <a href="{{ route('account.kyc') }}" wire:navigate
               class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">KYC</a>
            <a href="{{ route('account.wallet') }}" wire:navigate
               class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Wallet</a>
        </div>
    </header>

    <section class="grid gap-8 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900/40">
            <h2 class="text-lg font-medium text-slate-900 dark:text-white">Your projects (client)</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($owned as $p)
                    <li>
                        <a href="{{ route('projects.show', $p) }}" wire:navigate class="block rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-950/60 dark:hover:border-indigo-500/40">
                            <span class="font-medium text-slate-900 dark:text-white">{{ $p->title }}</span>
                            <span class="ml-2 text-xs uppercase text-slate-500">{{ $p->status->value }}</span>
                        </a>
                    </li>
                @empty
                    <li class="text-slate-500">No projects yet.</li>
                @endforelse
            </ul>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900/40">
            <h2 class="text-lg font-medium text-slate-900 dark:text-white">Assigned to you</h2>
            <ul class="mt-4 space-y-3">
                @forelse ($assigned as $p)
                    <li>
                        <a href="{{ route('projects.show', $p) }}" wire:navigate class="block rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 hover:border-indigo-400 dark:border-slate-800 dark:bg-slate-950/60 dark:hover:border-indigo-500/40">
                            <span class="font-medium text-slate-900 dark:text-white">{{ $p->title }}</span>
                            <span class="ml-2 text-xs uppercase text-slate-500">{{ $p->status->value }}</span>
                        </a>
                    </li>
                @empty
                    <li class="text-slate-500">No assigned projects.</li>
                @endforelse
            </ul>
        </div>
    </section>
</div>

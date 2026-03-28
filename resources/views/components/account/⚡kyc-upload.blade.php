<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts::app')] #[Title('KYC')] class extends Component
{
    use WithFileUploads;

    public $document;

    public function save(): void
    {
        $this->validate([
            'document' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $path = $this->document->store('kyc/'.auth()->id(), 'local');

        auth()->user()->update([
            'kyc_document_path' => $path,
            'kyc_status' => false,
        ]);

        session()->flash('status', 'Document uploaded. Pending verification (KYC not verified until approved).');
    }
};
?>

<div class="mx-auto max-w-lg space-y-6">
    <a href="{{ route('dashboard') }}" wire:navigate class="text-sm text-indigo-400 hover:text-indigo-300">&larr; Dashboard</a>
    <h1 class="text-2xl font-semibold text-white">KYC</h1>
    <p class="text-sm text-slate-400">Upload a PDF or image. Stored privately on the <code class="text-indigo-300">local</code> disk.</p>
    @if (session('status'))
        <p class="rounded-lg bg-indigo-900/40 px-3 py-2 text-sm text-indigo-200">{{ session('status') }}</p>
    @endif
    <form wire:submit="save" class="space-y-4 rounded-2xl border border-slate-800 bg-slate-900/40 p-6">
        <div>
            <label class="mb-1 block text-sm text-slate-400">Document</label>
            <input type="file" wire:model="document" accept=".pdf,.jpg,.jpeg,.png"
                   class="w-full text-sm text-slate-300 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-4 file:py-2 file:text-white" />
            @error('document') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <p class="text-xs text-slate-500">KYC verified: <span class="font-mono text-slate-300">{{ auth()->user()->kyc_status ? 'yes' : 'no' }}</span></p>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Submit</button>
    </form>
</div>

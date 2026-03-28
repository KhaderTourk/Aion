<?php

use App\Services\Web3\WalletVerificationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::app')] #[Title('Wallet')] class extends Component
{
    public string $walletAddress = '';

    public string $signature = '';

    public function requestNonce(): void
    {
        $nonce = bin2hex(random_bytes(16));
        $user = auth()->user();
        $user->update(['wallet_verification_nonce' => $nonce]);
        session()->flash('wallet_message', "Aion wallet link\nUser: {$user->id}\nNonce: {$nonce}");
    }

    public function challengeMessage(): string
    {
        $nonce = auth()->user()->wallet_verification_nonce ?? '';

        return "Aion wallet link\nUser: ".auth()->id()."\nNonce: ".$nonce;
    }

    public function verify(WalletVerificationService $wallets): void
    {
        $this->validate([
            'walletAddress' => ['required', 'string', 'regex:/^0x[a-fA-F0-9]{40}$/'],
            'signature' => ['required', 'string'],
        ]);

        $user = auth()->user();
        if (empty($user->wallet_verification_nonce)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'walletAddress' => 'Request a nonce first.',
            ]);
        }

        $message = $this->challengeMessage();
        $ok = $wallets->verify($this->walletAddress, $message, $this->signature);

        if (! $ok) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'signature' => 'Signature did not match the address.',
            ]);
        }

        $user->update([
            'wallet_address' => $this->walletAddress,
            'wallet_verified_at' => now(),
            'wallet_verification_nonce' => null,
        ]);

        session()->flash('status', 'Wallet linked successfully.');
    }
};
?>

<div class="mx-auto max-w-lg space-y-6">
    <a href="{{ route('dashboard') }}" wire:navigate class="text-sm text-indigo-400 hover:text-indigo-300">&larr; Dashboard</a>
    <h1 class="text-2xl font-semibold text-white">Link wallet</h1>
    <p class="text-sm text-slate-400">Sign the message with MetaMask (personal_sign) and paste the signature.</p>
    @if (session('status'))
        <p class="rounded-lg bg-emerald-900/40 px-3 py-2 text-sm text-emerald-200">{{ session('status') }}</p>
    @endif
    <div class="rounded-2xl border border-slate-800 bg-slate-900/40 p-6 space-y-4">
        <button type="button" wire:click="requestNonce"
                class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white hover:bg-slate-700">Generate nonce &amp; message</button>
        @if (session('wallet_message'))
            <div>
                <p class="text-xs uppercase text-slate-500">Message to sign</p>
                <pre class="mt-1 whitespace-pre-wrap rounded-lg bg-black/40 p-3 text-xs text-slate-300">{{ session('wallet_message') }}</pre>
            </div>
        @endif
        <div>
            <label class="mb-1 block text-sm text-slate-400">Wallet address</label>
            <input wire:model.blur="walletAddress" type="text" placeholder="0x..."
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white" />
            @error('walletAddress') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-sm text-slate-400">Signature (0x…)</label>
            <textarea wire:model.blur="signature" rows="3"
                      class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-white"></textarea>
            @error('signature') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
        </div>
        <button type="button" wire:click="verify"
                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">Verify &amp; save</button>
        <p class="text-xs text-slate-500">Linked: <span class="font-mono text-slate-300">{{ auth()->user()->wallet_address ?? '—' }}</span></p>
    </div>
</div>

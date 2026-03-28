<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name') }} — Aion</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-full flex-col bg-slate-50 text-slate-900 antialiased transition-colors dark:bg-slate-950 dark:text-slate-100">
    <header class="border-b border-slate-200/80 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-slate-950/90">
        <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ url('/') }}" wire:navigate class="text-sm font-semibold tracking-tight text-slate-900 dark:text-white">
                Aion
            </a>
            <nav class="flex flex-1 items-center justify-end gap-3 text-sm">
                @auth
                    <a href="{{ route('dashboard') }}" wire:navigate class="text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Dashboard</a>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" wire:navigate class="text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Sign in</a>
                    <a href="{{ route('register') }}" wire:navigate class="rounded-md bg-slate-900 px-3 py-1.5 text-white hover:bg-slate-800 dark:bg-indigo-600 dark:hover:bg-indigo-500">Register</a>
                @endauth
                <button
                    type="button"
                    id="aion-theme-toggle"
                    class="rounded-md border border-slate-200 px-2 py-1 text-xs font-medium text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    aria-label="Toggle light and dark mode"
                >
                    <span class="dark:hidden">Dark</span>
                    <span class="hidden dark:inline">Light</span>
                </button>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6">
        {{ $slot }}
    </main>

    <footer class="mt-auto border-t border-slate-200/80 py-6 text-center text-xs text-slate-500 dark:border-slate-800 dark:text-slate-500">
        <p>&copy; {{ date('Y') }} Aion · B2B freelance · AI audit · Web3 escrow</p>
    </footer>

    @livewireScripts
</body>
</html>

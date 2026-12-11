<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 antialiased dark:bg-zinc-900">
        <header class="border-b border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-800">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
                <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white" wire:navigate>
                    <x-app-logo />
                </a>
                <nav class="flex items-center gap-4 text-sm">
                    <a href="{{ route('home') }}" class="text-zinc-600 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white" wire:navigate>Versenyek</a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="font-medium text-brand-600 hover:text-brand-700 dark:text-brand-300" wire:navigate>Irányítópult</a>
                    @else
                        <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:text-brand-700 dark:text-brand-300" wire:navigate>Belépés</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6">
            {{ $slot }}
        </main>

        @fluxScripts
    </body>
</html>

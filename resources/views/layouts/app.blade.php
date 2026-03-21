<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Carte des Coins à Morilles') — Alsace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Source+Sans+3:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-[var(--color-bark)]">

    <nav class="bg-[var(--color-bark)]">
        <div class="max-w-6xl mx-auto px-6">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                    <span class="text-lg opacity-80 group-hover:opacity-100 transition">🍄</span>
                    <span class="font-display text-[var(--color-parchment)] text-xl tracking-tight">Carte Morilles</span>
                </a>
                <div class="flex items-center gap-8 text-sm font-medium">
                    <a href="{{ route('home') }}"
                       class="transition {{ request()->routeIs('home') ? 'text-[var(--color-parchment)]' : 'text-[var(--color-bark-muted)] hover:text-[var(--color-parchment)]' }}">
                        Accueil
                    </a>
                    <a href="{{ route('geo-files.index') }}"
                       class="transition {{ request()->routeIs('geo-files.*') ? 'text-[var(--color-parchment)]' : 'text-[var(--color-bark-muted)] hover:text-[var(--color-parchment)]' }}">
                        Fichiers
                    </a>
                    <a href="{{ route('maps.index') }}"
                       class="transition {{ request()->routeIs('maps.*') ? 'text-[var(--color-parchment)]' : 'text-[var(--color-bark-muted)] hover:text-[var(--color-parchment)]' }}">
                        Cartes
                    </a>
                </div>
            </div>
        </div>
    </nav>

    {{-- Decorative topo line --}}
    <div class="topo-line h-[6px]"></div>

    @if(session('success'))
        <div class="max-w-6xl mx-auto px-6 mt-5">
            <div class="bg-[var(--color-forest-light)] border border-[var(--color-forest)]/20 text-[var(--color-forest)] rounded-xl px-5 py-3 text-sm font-medium">
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('info'))
        <div class="max-w-6xl mx-auto px-6 mt-5">
            <div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-5 py-3 text-sm font-medium">
                {{ session('info') }}
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="max-w-6xl mx-auto px-6 mt-5">
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-5 py-3 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <main class="max-w-6xl mx-auto px-6 py-10">
        @yield('content')
    </main>

    <footer class="border-t border-[var(--color-bark-muted)]/15 mt-16">
        <div class="max-w-6xl mx-auto px-6 py-8 flex items-center justify-between text-xs text-[var(--color-bark-muted)]">
            <span>Carte des Coins à Morilles — Alsace &amp; Franche-Comté</span>
            <span>Données IGN &amp; BRGM</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

<!DOCTYPE html>
<html lang="fr" class="h-full bg-stone-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Carte des Coins à Morilles') — Alsace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-stone-800">
    <nav class="bg-stone-800 shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="text-2xl">🍄</span>
                    <span class="text-white font-bold text-lg">Carte Morilles Alsace</span>
                </a>
                <div class="flex items-center gap-6">
                    <a href="{{ route('home') }}"
                       class="text-stone-300 hover:text-white transition {{ request()->routeIs('home') ? 'text-white font-semibold' : '' }}">
                        Accueil
                    </a>
                    <a href="{{ route('geo-files.index') }}"
                       class="text-stone-300 hover:text-white transition {{ request()->routeIs('geo-files.*') ? 'text-white font-semibold' : '' }}">
                        Fichiers
                    </a>
                    <a href="{{ route('maps.index') }}"
                       class="text-stone-300 hover:text-white transition {{ request()->routeIs('maps.*') ? 'text-white font-semibold' : '' }}">
                        Cartes
                    </a>
                </div>
            </div>
        </div>
    </nav>

    @if(session('success'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-4">
                {{ session('success') }}
            </div>
        </div>
    @endif

    @if(session('info'))
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="bg-blue-50 border border-blue-200 text-blue-800 rounded-lg p-4">
                {{ session('info') }}
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-4">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @yield('content')
    </main>

    <footer class="border-t border-stone-200 mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-stone-400 text-sm">
            Carte des Coins à Morilles — Alsace (67 &amp; 68) — Données publiques IGN &amp; BRGM
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

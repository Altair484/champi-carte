@extends('layouts.app')

@section('title', 'Accueil')

@section('content')
    {{-- Hero --}}
    <div class="mb-10 text-center">
        <h1 class="font-display text-4xl text-[var(--color-bark)] tracking-tight">Carte des Coins à Morilles</h1>
        <p class="mt-3 text-[var(--color-bark-muted)] text-lg">Alsace &amp; Franche-Comté — 67, 68, 25, 70, 90</p>
        <div class="topo-line h-[6px] mt-6 max-w-md mx-auto"></div>
    </div>

    {{-- Bandeau météo morilles --}}
    @if(isset($morelWeather))
        <section class="mb-10">
            <div class="bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 overflow-hidden
                {{ $morelWeather['verdict_color'] === 'green' ? 'bg-[var(--color-forest-light)]' : '' }}
                {{ $morelWeather['verdict_color'] === 'yellow' ? 'bg-[var(--color-blonde-light)]' : '' }}
                {{ $morelWeather['verdict_color'] === 'orange' ? 'bg-[var(--color-clay-light)]' : '' }}
                {{ $morelWeather['verdict_color'] === 'red' ? 'bg-red-50' : '' }}
                {{ $morelWeather['verdict_color'] === 'gray' ? 'bg-[var(--color-parchment-dark)]' : '' }}"
                style="border-left: 5px solid {{ $morelWeather['verdict_color'] === 'green' ? 'var(--color-forest)' : ($morelWeather['verdict_color'] === 'yellow' ? 'var(--color-blonde)' : ($morelWeather['verdict_color'] === 'orange' ? 'var(--color-clay)' : ($morelWeather['verdict_color'] === 'red' ? '#dc2626' : 'var(--color-bark-muted)'))) }}">
                <div class="p-5">
                    <div class="flex items-start gap-4">
                        <div class="text-3xl">
                            @if($morelWeather['verdict_color'] === 'green') 🍄
                            @elseif($morelWeather['verdict_color'] === 'red') ❄️
                            @elseif($morelWeather['verdict_color'] === 'orange') 🌤️
                            @else ⏳
                            @endif
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-1">
                                <h2 class="font-display text-xl
                                    {{ $morelWeather['verdict_color'] === 'green' ? 'text-[var(--color-forest)]' : '' }}
                                    {{ $morelWeather['verdict_color'] === 'yellow' ? 'text-[var(--color-blonde)]' : '' }}
                                    {{ $morelWeather['verdict_color'] === 'orange' ? 'text-[var(--color-clay)]' : '' }}
                                    {{ $morelWeather['verdict_color'] === 'red' ? 'text-red-700' : '' }}
                                    {{ $morelWeather['verdict_color'] === 'gray' ? 'text-[var(--color-bark-muted)]' : '' }}">
                                    {{ $morelWeather['verdict'] }}
                                </h2>
                                <span class="text-xs text-[var(--color-bark-muted)]">Conditions du {{ date('d/m/Y') }}</span>
                            </div>
                            <p class="text-sm text-[var(--color-bark-light)]">{{ $morelWeather['verdict_detail'] ?? '' }}</p>

                            @if($morelWeather['available'] ?? false)
                                <div class="flex flex-wrap gap-6 mt-3 text-xs text-[var(--color-bark-muted)]">
                                    @if(isset($morelWeather['soil_temp']))
                                        <div>
                                            <span class="score-display font-semibold text-[var(--color-bark)]">{{ $morelWeather['soil_temp'] }}°C</span>
                                            sol (6cm)
                                        </div>
                                    @endif
                                    <div>
                                        <span class="score-display font-semibold text-[var(--color-bark)]">{{ $morelWeather['avg_min_temp_7d'] }}°C</span>
                                        nuits moy. (7j)
                                    </div>
                                    <div>
                                        <span class="score-display font-semibold text-[var(--color-bark)]">{{ $morelWeather['precip_7d'] }}mm</span>
                                        pluie (7j)
                                    </div>
                                    @if(isset($morelWeather['current_temp_max']))
                                        <div>
                                            <span class="score-display font-semibold text-[var(--color-bark)]">{{ $morelWeather['current_temp_min'] }}° / {{ $morelWeather['current_temp_max'] }}°</span>
                                            aujourd'hui
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Étape 1 : Fichiers --}}
    <section class="mb-12">
        <h2 class="font-display text-2xl text-[var(--color-bark)] mb-5">1. Données géographiques</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($fileTypes as $key => $ft)
                <div class="card-hover bg-[var(--color-cream)] rounded-xl border p-5
                    {{ $ft['file'] ? 'border-[var(--color-forest)]/25' : 'border-dashed border-[var(--color-bark-muted)]/30' }}">
                    <div class="flex items-center gap-3 mb-3">
                        <span class="text-2xl">{{ $ft['type']->icon() }}</span>
                        <div>
                            <h3 class="font-semibold text-sm text-[var(--color-bark)]">{{ $ft['type']->label() }}</h3>
                            @if(!$ft['type']->isRequired())
                                <span class="text-xs text-[var(--color-bark-muted)]">Optionnel</span>
                            @endif
                        </div>
                    </div>

                    @if($ft['file'])
                        <div class="flex items-center gap-2 text-[var(--color-forest)] text-sm">
                            <span class="w-2 h-2 rounded-full bg-[var(--color-forest)] inline-block"></span>
                            <span class="truncate">{{ $ft['file']->original_filename }}</span>
                        </div>
                        <p class="text-xs text-[var(--color-bark-muted)] mt-1">{{ $ft['file']->humanFileSize() }}</p>
                    @else
                        <p class="text-sm text-[var(--color-bark-muted)]">Non importé</p>
                        <a href="{{ $ft['config']['url'] }}" target="_blank" rel="noopener"
                           class="text-xs text-[var(--color-blonde)] hover:underline mt-1 inline-block">
                            Télécharger les données &rarr;
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-4">
            <a href="{{ route('geo-files.index') }}" class="text-sm text-[var(--color-bark-light)] hover:text-[var(--color-bark)] font-medium transition">
                Gérer les fichiers &rarr;
            </a>
        </div>
    </section>

    {{-- Étape 2 : Générer --}}
    <section class="mb-12">
        <h2 class="font-display text-2xl text-[var(--color-bark)] mb-5">2. Générer une carte</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach(\App\Enums\Species::cases() as $species)
                <div class="card-hover bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 p-6" style="border-top: 4px solid {{ $species->color() }}">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-4 h-4 rounded-full" style="background-color: {{ $species->color() }}"></div>
                        <h3 class="font-display text-xl text-[var(--color-bark)]">{{ $species->label() }}</h3>
                    </div>
                    <p class="text-sm text-[var(--color-bark-light)] mb-5">
                        @if($species === \App\Enums\Species::MorillesBlondes)
                            Forêts feuillues de piémont, sols calcaires, 180–420m d'altitude.
                        @elseif($species === \App\Enums\Species::MorillesConiques)
                            Forêts de résineux d'altitude, sols siliceux, 420–900m d'altitude.
                        @elseif($species === \App\Enums\Species::Cepes)
                            Hêtraies, chênaies et forêts mixtes, sols acides, 200–1100m. Été-automne.
                        @endif
                    </p>
                    <form action="{{ route('maps.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="species" value="{{ $species->value }}">
                        <button type="submit"
                                {{ !$canGenerate ? 'disabled' : '' }}
                                class="btn-press w-full px-4 py-2.5 rounded-xl text-white font-semibold transition
                                       {{ $canGenerate ? 'hover:opacity-90 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}"
                                style="background-color: {{ $species->color() }}">
                            Générer la carte
                        </button>
                    </form>
                    @if(!$canGenerate)
                        <p class="text-xs text-[var(--color-bark-muted)] mt-2 text-center">Importez d'abord tous les fichiers requis.</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Dernières cartes --}}
    @if($latestMaps->count() > 0)
        <section>
            <h2 class="font-display text-2xl text-[var(--color-bark)] mb-5">Dernières cartes générées</h2>
            <div class="bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-[var(--color-parchment-dark)] border-b border-[var(--color-bark-muted)]/15">
                        <tr>
                            <th class="px-5 py-3 text-left font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Espèce</th>
                            <th class="px-5 py-3 text-left font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Statut</th>
                            <th class="px-5 py-3 text-left font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Date</th>
                            <th class="px-5 py-3 text-right font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--color-bark-muted)]/10">
                        @foreach($latestMaps as $map)
                            <tr class="hover:bg-[var(--color-parchment-dark)]/50 transition">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-3 h-3 rounded-full" style="background-color: {{ $map->species->color() }}"></div>
                                        <span class="text-[var(--color-bark)]">{{ $map->species->label() }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $map->status->cssClasses() }}">
                                        {{ $map->status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 font-mono text-[var(--color-bark-light)] text-xs">{{ $map->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('maps.show', $map) }}" class="text-[var(--color-blonde)] hover:underline font-medium text-sm">Voir &rarr;</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

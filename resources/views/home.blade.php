@extends('layouts.app')

@section('title', 'Accueil')

@section('content')
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-stone-800">Carte des Coins à Morilles</h1>
        <p class="mt-2 text-stone-500">Alsace &amp; Franche-Comté (67, 68, 25, 70, 90)</p>
    </div>

    {{-- Bandeau météo morilles --}}
    @if(isset($morelWeather))
        <section class="mb-8">
            <div class="rounded-xl border shadow-sm overflow-hidden
                {{ $morelWeather['verdict_color'] === 'green' ? 'bg-green-50 border-green-300' : '' }}
                {{ $morelWeather['verdict_color'] === 'yellow' ? 'bg-amber-50 border-amber-300' : '' }}
                {{ $morelWeather['verdict_color'] === 'orange' ? 'bg-orange-50 border-orange-300' : '' }}
                {{ $morelWeather['verdict_color'] === 'red' ? 'bg-red-50 border-red-300' : '' }}
                {{ $morelWeather['verdict_color'] === 'gray' ? 'bg-stone-50 border-stone-200' : '' }}">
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
                                <h2 class="font-bold text-lg
                                    {{ $morelWeather['verdict_color'] === 'green' ? 'text-green-800' : '' }}
                                    {{ $morelWeather['verdict_color'] === 'yellow' ? 'text-amber-800' : '' }}
                                    {{ $morelWeather['verdict_color'] === 'orange' ? 'text-orange-800' : '' }}
                                    {{ $morelWeather['verdict_color'] === 'red' ? 'text-red-800' : '' }}
                                    {{ $morelWeather['verdict_color'] === 'gray' ? 'text-stone-600' : '' }}">
                                    {{ $morelWeather['verdict'] }}
                                </h2>
                                <span class="text-xs text-stone-400">Conditions du {{ date('d/m/Y') }}</span>
                            </div>
                            <p class="text-sm text-stone-600">{{ $morelWeather['verdict_detail'] ?? '' }}</p>

                            @if($morelWeather['available'] ?? false)
                                <div class="flex flex-wrap gap-6 mt-3 text-xs text-stone-500">
                                    @if(isset($morelWeather['soil_temp']))
                                        <div>
                                            <span class="font-medium text-stone-700">{{ $morelWeather['soil_temp'] }}°C</span>
                                            sol (6cm)
                                        </div>
                                    @endif
                                    <div>
                                        <span class="font-medium text-stone-700">{{ $morelWeather['avg_min_temp_7d'] }}°C</span>
                                        nuits moy. (7j)
                                    </div>
                                    <div>
                                        <span class="font-medium text-stone-700">{{ $morelWeather['precip_7d'] }}mm</span>
                                        pluie (7j)
                                    </div>
                                    @if(isset($morelWeather['current_temp_max']))
                                        <div>
                                            <span class="font-medium text-stone-700">{{ $morelWeather['current_temp_min'] }}° / {{ $morelWeather['current_temp_max'] }}°</span>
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
    <section class="mb-10">
        <h2 class="text-xl font-semibold text-stone-700 mb-4">1. Données géographiques</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($fileTypes as $key => $ft)
                <div class="bg-white rounded-xl border {{ $ft['file'] ? 'border-green-300 bg-green-50/30' : 'border-stone-200' }} p-5 shadow-sm">
                    <div class="flex items-center gap-3 mb-3">
                        <span class="text-2xl">{{ $ft['type']->icon() }}</span>
                        <div>
                            <h3 class="font-semibold text-sm text-stone-700">{{ $ft['type']->label() }}</h3>
                            @if(!$ft['type']->isRequired())
                                <span class="text-xs text-stone-400">Optionnel</span>
                            @endif
                        </div>
                    </div>

                    @if($ft['file'])
                        <div class="flex items-center gap-2 text-green-700 text-sm">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                            <span class="truncate">{{ $ft['file']->original_filename }}</span>
                        </div>
                        <p class="text-xs text-stone-400 mt-1">{{ $ft['file']->humanFileSize() }}</p>
                    @else
                        <p class="text-sm text-stone-400">Non importé</p>
                        <a href="{{ $ft['config']['url'] }}" target="_blank" rel="noopener"
                           class="text-xs text-blue-600 hover:underline mt-1 inline-block">
                            Télécharger les données &rarr;
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="mt-4">
            <a href="{{ route('geo-files.index') }}" class="text-sm text-stone-600 hover:text-stone-800 font-medium">
                Gérer les fichiers &rarr;
            </a>
        </div>
    </section>

    {{-- Étape 2 : Générer --}}
    <section class="mb-10">
        <h2 class="text-xl font-semibold text-stone-700 mb-4">2. Générer une carte</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach(\App\Enums\Species::cases() as $species)
                <div class="bg-white rounded-xl border border-stone-200 p-6 shadow-sm">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-4 h-4 rounded-full" style="background-color: {{ $species->color() }}"></div>
                        <h3 class="font-semibold text-lg">{{ $species->label() }}</h3>
                    </div>
                    <p class="text-sm text-stone-500 mb-4">
                        @if($species === \App\Enums\Species::MorillesBlondes)
                            Forêts feuillues de piémont, sols calcaires, 180–420m d'altitude.
                        @else
                            Forêts de résineux d'altitude, sols siliceux, 420–900m d'altitude.
                        @endif
                    </p>
                    <form action="{{ route('maps.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="species" value="{{ $species->value }}">
                        <button type="submit"
                                {{ !$canGenerate ? 'disabled' : '' }}
                                class="w-full px-4 py-2 rounded-lg text-white font-medium transition
                                       {{ $canGenerate ? 'hover:opacity-90 cursor-pointer' : 'opacity-50 cursor-not-allowed' }}"
                                style="background-color: {{ $species->color() }}">
                            Générer la carte
                        </button>
                    </form>
                    @if(!$canGenerate)
                        <p class="text-xs text-stone-400 mt-2 text-center">Importez d'abord tous les fichiers requis.</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Dernières cartes --}}
    @if($latestMaps->count() > 0)
        <section>
            <h2 class="text-xl font-semibold text-stone-700 mb-4">Dernières cartes générées</h2>
            <div class="bg-white rounded-xl border border-stone-200 overflow-hidden shadow-sm">
                <table class="w-full text-sm">
                    <thead class="bg-stone-50 border-b border-stone-200">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium text-stone-500">Espèce</th>
                            <th class="px-4 py-3 text-left font-medium text-stone-500">Statut</th>
                            <th class="px-4 py-3 text-left font-medium text-stone-500">Date</th>
                            <th class="px-4 py-3 text-right font-medium text-stone-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($latestMaps as $map)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="w-3 h-3 rounded-full" style="background-color: {{ $map->species->color() }}"></div>
                                        {{ $map->species->label() }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $map->status->cssClasses() }}">
                                        {{ $map->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-stone-500">{{ $map->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('maps.show', $map) }}" class="text-blue-600 hover:underline">Voir</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

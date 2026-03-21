@extends('layouts.app')

@section('title', $mapGeneration->species->label())

@section('content')
    <div class="mb-6">
        <a href="{{ route('maps.index') }}" class="text-sm text-stone-500 hover:text-stone-700">&larr; Retour aux cartes</a>
    </div>

    <div class="flex items-center gap-4 mb-6">
        <div class="w-5 h-5 rounded-full" style="background-color: {{ $mapGeneration->species->color() }}"></div>
        <h1 class="text-3xl font-bold text-stone-800">{{ $mapGeneration->species->label() }}</h1>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $mapGeneration->status->cssClasses() }}">
            {{ $mapGeneration->status->label() }}
        </span>
    </div>

    @if($mapGeneration->status === \App\Enums\MapGenerationStatus::Processing || $mapGeneration->status === \App\Enums\MapGenerationStatus::Pending)
        {{-- Processing state --}}
        <div class="bg-white rounded-xl border border-stone-200 p-12 text-center shadow-sm" id="processing-card">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-blue-50 mb-4">
                <svg class="w-8 h-8 text-blue-500 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h2 class="text-xl font-semibold text-stone-700">Traitement en cours...</h2>
            <p class="text-stone-500 mt-2">Les données géographiques sont en cours d'analyse. Cette opération peut prendre plusieurs minutes.</p>
            <div class="mt-4 text-sm text-stone-400" id="processing-status">En attente du traitement...</div>
        </div>

        @push('scripts')
        <script>
            (function() {
                const statusUrl = "{{ route('maps.status', $mapGeneration) }}";
                const interval = setInterval(async () => {
                    try {
                        const response = await fetch(statusUrl);
                        const data = await response.json();
                        document.getElementById('processing-status').textContent = data.status_label;
                        if (data.status === 'completed' || data.status === 'failed') {
                            clearInterval(interval);
                            window.location.reload();
                        }
                    } catch (e) {
                        console.error('Status check failed:', e);
                    }
                }, 3000);
            })();
        </script>
        @endpush

    @elseif($mapGeneration->status === \App\Enums\MapGenerationStatus::Completed)
        {{-- Completed state --}}
        <div class="space-y-6">

            {{-- Avis temps réel par espèce --}}
            @if(isset($morelWeather))
                <div class="rounded-xl border shadow-sm overflow-hidden
                    {{ $morelWeather['verdict_color'] === 'green' ? 'bg-green-50 border-green-300' : '' }}
                    {{ $morelWeather['verdict_color'] === 'yellow' ? 'bg-amber-50 border-amber-300' : '' }}
                    {{ $morelWeather['verdict_color'] === 'orange' ? 'bg-orange-50 border-orange-300' : '' }}
                    {{ $morelWeather['verdict_color'] === 'red' ? 'bg-red-50 border-red-300' : '' }}
                    {{ $morelWeather['verdict_color'] === 'gray' ? 'bg-stone-50 border-stone-200' : '' }}"
                    style="border-left: 5px solid {{ $mapGeneration->species->color() }}">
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
                                <div class="flex items-center gap-3 flex-wrap mb-1">
                                    <h2 class="font-bold text-lg
                                        {{ $morelWeather['verdict_color'] === 'green' ? 'text-green-800' : '' }}
                                        {{ $morelWeather['verdict_color'] === 'yellow' ? 'text-amber-800' : '' }}
                                        {{ $morelWeather['verdict_color'] === 'orange' ? 'text-orange-800' : '' }}
                                        {{ $morelWeather['verdict_color'] === 'red' ? 'text-red-800' : '' }}
                                        {{ $morelWeather['verdict_color'] === 'gray' ? 'text-stone-600' : '' }}"
                                        id="weather-verdict">
                                        {{ $mapGeneration->species->label() }} — {{ $morelWeather['verdict'] }}
                                    </h2>
                                    <select id="weather-location"
                                            class="text-xs border border-stone-300 rounded-lg px-2 py-1 bg-white text-stone-600 cursor-pointer">
                                        @foreach($weatherLocations as $key => $label)
                                            <option value="{{ $key }}" {{ ($morelWeather['location_key'] ?? '') === $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="text-xs text-stone-400" id="weather-date">{{ date('d/m/Y') }}</span>
                                </div>
                                <p class="text-sm text-stone-600">{{ $morelWeather['verdict_detail'] ?? '' }}</p>
                                @if(!empty($morelWeather['verdict_action']))
                                    <p class="text-sm font-medium mt-2" style="color: {{ $mapGeneration->species->color() }}">
                                        &rarr; {{ $morelWeather['verdict_action'] }}
                                    </p>
                                @endif

                                @if($morelWeather['available'] ?? false)
                                    <div class="flex flex-wrap gap-6 mt-3 text-xs text-stone-500">
                                        @if(isset($morelWeather['soil_temp']))
                                            <div>
                                                <span class="font-semibold text-stone-700">{{ $morelWeather['soil_temp'] }}°C</span>
                                                sol (6cm)
                                            </div>
                                        @endif
                                        <div>
                                            <span class="font-semibold text-stone-700">{{ $morelWeather['avg_min_temp_7d'] }}°C</span>
                                            nuits moy.
                                        </div>
                                        <div>
                                            <span class="font-semibold text-stone-700">{{ $morelWeather['precip_7d'] }}mm</span>
                                            pluie 7j
                                        </div>
                                        @if(isset($morelWeather['current_temp_max']))
                                            <div>
                                                <span class="font-semibold text-stone-700">{{ $morelWeather['current_temp_min'] }}° / {{ $morelWeather['current_temp_max'] }}°</span>
                                                aujourd'hui
                                            </div>
                                        @endif
                                        <div>
                                            <span class="font-semibold text-stone-700">{{ $morelWeather['location_alt'] ?? '?' }}m</span>
                                            altitude station
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @push('scripts')
                <script>
                    document.getElementById('weather-location').addEventListener('change', function() {
                        var url = new URL(window.location.href);
                        url.searchParams.set('location', this.value);
                        window.location.href = url.toString();
                    });
                </script>
                @endpush
            @endif

            {{-- Map iframe --}}
            <div class="bg-white rounded-xl border border-stone-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-stone-100 flex items-center justify-between">
                    <h2 class="font-semibold text-stone-700">Carte interactive</h2>
                    @if($mapGeneration->png_map_path)
                        <a href="{{ Storage::url($mapGeneration->png_map_path) }}"
                           download
                           class="inline-flex items-center gap-2 px-4 py-2 bg-stone-800 text-white rounded-lg text-sm font-medium hover:bg-stone-700 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Télécharger PNG HD
                        </a>
                    @endif
                </div>
                @if($mapGeneration->html_map_path)
                    <iframe src="{{ Storage::url($mapGeneration->html_map_path) }}"
                            class="w-full border-0"
                            style="height: 70vh;"
                            loading="lazy"></iframe>
                @endif
            </div>

            {{-- Conseils terrain --}}
            @php
                $tips = [
                    'morilles_blondes' => [
                        'icon' => '🌳',
                        'trees' => 'Frêne, orme, noisetier — ce sont les arbres-clés. Le chêne seul est moins favorable.',
                        'where' => 'Au pied des frênes, dans un rayon de 2-3m. Soulevez doucement les feuilles mortes, les morilles percent souvent encore cachées sous la litière.',
                        'indicators' => 'Anémones des bois (blanches) et ficaires (jaunes) en fleur = les morilles arrivent dans 10-15 jours.',
                        'edge' => 'Les lisières entre feuillus et résineux sont des zones de prédilection. Les zones marquées d\'un contour vert sur la carte sont ces lisières.',
                        'weather' => 'Il faut 10-15mm de pluie récente, puis des nuits >7°C et des journées >12°C. Le sol doit atteindre 8-10°C.',
                        'exposure' => 'Préférez les versants est et sud-est, les zones abritées du vent.',
                    ],
                    'morilles_coniques' => [
                        'icon' => '🌲',
                        'trees' => 'Sapin, épicéa — sous-bois frais et humide des Hautes Vosges.',
                        'where' => 'Dans les clairières, les lisières, et les zones de mousse sous les sapins. Souvent sur les pentes, dans les aiguilles décomposées.',
                        'indicators' => 'Fonte des neiges terminée + premiers bourgeons des hêtres en altitude.',
                        'edge' => 'Les transitions résineux/feuillus en altitude sont particulièrement favorables.',
                        'weather' => 'Après la fonte des neiges, quand le sol atteint 8-10°C. Plus tardives que les blondes (avril-mai en altitude).',
                        'exposure' => 'Versants nord et est, zones ombragées et fraîches.',
                    ],
                ];
                $tip = $tips[$mapGeneration->species->value] ?? $tips['morilles_blondes'];
            @endphp
            <div class="bg-white rounded-xl border border-stone-200 shadow-sm p-6" style="border-left: 4px solid {{ $mapGeneration->species->color() }}">
                <h2 class="font-semibold text-stone-700 mb-4 flex items-center gap-2">
                    <span class="text-xl">{{ $tip['icon'] }}</span>
                    Conseils terrain
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-stone-600">
                    <div>
                        <h3 class="font-semibold text-stone-700 mb-1">Arbres-clés</h3>
                        <p>{{ $tip['trees'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-stone-700 mb-1">Où chercher exactement</h3>
                        <p>{{ $tip['where'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-stone-700 mb-1">Plantes indicatrices</h3>
                        <p>{{ $tip['indicators'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-stone-700 mb-1">Lisières</h3>
                        <p>{{ $tip['edge'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-stone-700 mb-1">Conditions météo</h3>
                        <p>{{ $tip['weather'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-stone-700 mb-1">Exposition</h3>
                        <p>{{ $tip['exposure'] }}</p>
                    </div>
                </div>
            </div>

            {{-- Details --}}
            <div class="bg-white rounded-xl border border-stone-200 shadow-sm p-6">
                <h2 class="font-semibold text-stone-700 mb-4">Détails</h2>
                <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div>
                        <dt class="text-stone-400">Démarré le</dt>
                        <dd class="font-medium">{{ $mapGeneration->started_at?->format('d/m/Y H:i:s') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-400">Terminé le</dt>
                        <dd class="font-medium">{{ $mapGeneration->completed_at?->format('d/m/Y H:i:s') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-400">Contours</dt>
                        <dd class="font-medium">{{ $mapGeneration->boundariesFile?->original_filename ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-400">Forêts</dt>
                        <dd class="font-medium">{{ $mapGeneration->forestFile?->original_filename ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-400">Géologie</dt>
                        <dd class="font-medium">{{ $mapGeneration->geologyFile?->original_filename ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-stone-400">Altitude</dt>
                        <dd class="font-medium">{{ $mapGeneration->altitudeFile?->original_filename ?? 'Non fourni' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

    @elseif($mapGeneration->status === \App\Enums\MapGenerationStatus::Failed)
        {{-- Failed state --}}
        <div class="bg-white rounded-xl border border-red-200 p-8 shadow-sm">
            <div class="flex items-center gap-3 mb-4">
                <svg class="w-6 h-6 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                <h2 class="text-lg font-semibold text-red-800">La génération a échoué</h2>
            </div>
            @if($mapGeneration->error_message)
                <pre class="bg-red-50 rounded-lg p-4 text-sm text-red-700 overflow-x-auto whitespace-pre-wrap">{{ $mapGeneration->error_message }}</pre>
            @endif
            @if($mapGeneration->processing_log)
                <details class="mt-4">
                    <summary class="text-sm text-stone-500 cursor-pointer hover:text-stone-700">Voir le log complet</summary>
                    <pre class="mt-2 bg-stone-50 rounded-lg p-4 text-xs text-stone-600 overflow-x-auto whitespace-pre-wrap">{{ $mapGeneration->processing_log }}</pre>
                </details>
            @endif
        </div>
    @endif
@endsection

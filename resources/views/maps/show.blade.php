@extends('layouts.app')

@section('title', $mapGeneration->species->label())

@section('content')
    <div class="mb-6">
        <a href="{{ route('maps.index') }}" class="text-sm text-[var(--color-bark-muted)] hover:text-[var(--color-bark)] transition">&larr; Retour aux cartes</a>
    </div>

    <div class="flex items-center gap-4 mb-8">
        <div class="w-5 h-5 rounded-full" style="background-color: {{ $mapGeneration->species->color() }}"></div>
        <h1 class="font-display text-3xl text-[var(--color-bark)]">{{ $mapGeneration->species->label() }}</h1>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $mapGeneration->status->cssClasses() }}">
            {{ $mapGeneration->status->label() }}
        </span>
    </div>

    @if($mapGeneration->status === \App\Enums\MapGenerationStatus::Processing || $mapGeneration->status === \App\Enums\MapGenerationStatus::Pending)
        {{-- Processing state --}}
        <div class="bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 p-12 text-center" id="processing-card">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-[var(--color-blonde-light)] mb-4">
                <svg class="w-8 h-8 animate-spin" style="color: {{ $mapGeneration->species->color() }}" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <h2 class="font-display text-xl text-[var(--color-bark)]">Traitement en cours...</h2>
            <p class="text-[var(--color-bark-light)] mt-2">Les données géographiques sont en cours d'analyse. Cette opération peut prendre plusieurs minutes.</p>
            <div class="mt-4 text-sm text-[var(--color-bark-muted)] animate-pulse-soft" id="processing-status">En attente du traitement...</div>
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
                <div class="bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 overflow-hidden
                    {{ $morelWeather['verdict_color'] === 'green' ? 'bg-[var(--color-forest-light)]' : '' }}
                    {{ $morelWeather['verdict_color'] === 'yellow' ? 'bg-[var(--color-blonde-light)]' : '' }}
                    {{ $morelWeather['verdict_color'] === 'orange' ? 'bg-[var(--color-clay-light)]' : '' }}
                    {{ $morelWeather['verdict_color'] === 'red' ? 'bg-red-50' : '' }}
                    {{ $morelWeather['verdict_color'] === 'gray' ? 'bg-[var(--color-parchment-dark)]' : '' }}"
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
                                    <h2 class="font-display text-xl
                                        {{ $morelWeather['verdict_color'] === 'green' ? 'text-[var(--color-forest)]' : '' }}
                                        {{ $morelWeather['verdict_color'] === 'yellow' ? 'text-[var(--color-blonde)]' : '' }}
                                        {{ $morelWeather['verdict_color'] === 'orange' ? 'text-[var(--color-clay)]' : '' }}
                                        {{ $morelWeather['verdict_color'] === 'red' ? 'text-red-700' : '' }}
                                        {{ $morelWeather['verdict_color'] === 'gray' ? 'text-[var(--color-bark-muted)]' : '' }}"
                                        id="weather-verdict">
                                        {{ $mapGeneration->species->label() }} — {{ $morelWeather['verdict'] }}
                                    </h2>
                                    <select id="weather-location"
                                            class="text-xs border border-[var(--color-bark-muted)]/30 rounded-xl px-3 py-1 bg-[var(--color-cream)] text-[var(--color-bark-light)] cursor-pointer focus:outline-none focus:ring-1 focus:ring-[var(--color-bark-muted)]/40">
                                        @foreach($weatherLocations as $key => $label)
                                            <option value="{{ $key }}" {{ ($morelWeather['location_key'] ?? '') === $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <span class="text-xs text-[var(--color-bark-muted)]" id="weather-date">{{ date('d/m/Y') }}</span>
                                </div>
                                <p class="text-sm text-[var(--color-bark-light)]">{{ $morelWeather['verdict_detail'] ?? '' }}</p>
                                @if(!empty($morelWeather['verdict_action']))
                                    <p class="text-sm font-semibold mt-2" style="color: {{ $mapGeneration->species->color() }}">
                                        &rarr; {{ $morelWeather['verdict_action'] }}
                                    </p>
                                @endif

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
                                            nuits moy.
                                        </div>
                                        <div>
                                            <span class="score-display font-semibold text-[var(--color-bark)]">{{ $morelWeather['precip_7d'] }}mm</span>
                                            pluie 7j
                                        </div>
                                        @if(isset($morelWeather['current_temp_max']))
                                            <div>
                                                <span class="score-display font-semibold text-[var(--color-bark)]">{{ $morelWeather['current_temp_min'] }}° / {{ $morelWeather['current_temp_max'] }}°</span>
                                                aujourd'hui
                                            </div>
                                        @endif
                                        <div>
                                            <span class="score-display font-semibold text-[var(--color-bark)]">{{ $morelWeather['location_alt'] ?? '?' }}m</span>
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
            <div class="bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 overflow-hidden shadow-sm">
                <div class="p-4 border-b border-[var(--color-bark-muted)]/10 flex items-center justify-between">
                    <h2 class="font-display text-lg text-[var(--color-bark)]">Carte interactive</h2>
                    @if($mapGeneration->png_map_path)
                        <a href="{{ Storage::url($mapGeneration->png_map_path) }}"
                           download
                           class="btn-press inline-flex items-center gap-2 px-4 py-2 bg-[var(--color-bark)] text-[var(--color-parchment)] rounded-xl text-sm font-semibold hover:bg-[var(--color-bark-light)] transition">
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
                    'cepes' => [
                        'icon' => '🍂',
                        'trees' => 'Hêtre, chêne, épicéa, pin sylvestre — les cèpes forment des mycorhizes avec ces arbres.',
                        'where' => 'Lisières, clairières, bords de chemins mousus. Souvent en groupes dans les sous-bois aérés et lumineux.',
                        'indicators' => 'Amanites tue-mouches (rouge à points blancs) = même habitat mycorhizien que les cèpes.',
                        'edge' => 'Les forêts mixtes hêtre-épicéa des Vosges (Champ du Feu, Donon, Ballon d\'Alsace) sont des spots de prédilection.',
                        'weather' => '30-50mm de forte pluie ("choc thermo-hydrique") suivi d\'un refroidissement à ~15°C. Les cèpes sortent 12 jours après.',
                        'exposure' => 'Versants ombragés et frais. Sol acide, bien drainé, pas trop humide.',
                    ],
                ];
                $tip = $tips[$mapGeneration->species->value] ?? $tips['morilles_blondes'];
            @endphp
            <div class="bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 p-6" style="border-left: 4px solid {{ $mapGeneration->species->color() }}">
                <h2 class="font-display text-xl text-[var(--color-bark)] mb-5 flex items-center gap-2">
                    <span class="text-xl">{{ $tip['icon'] }}</span>
                    Conseils terrain
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-sm text-[var(--color-bark-light)]">
                    <div>
                        <h3 class="font-semibold text-[var(--color-bark)] mb-1">Arbres-clés</h3>
                        <p>{{ $tip['trees'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-[var(--color-bark)] mb-1">Où chercher exactement</h3>
                        <p>{{ $tip['where'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-[var(--color-bark)] mb-1">Plantes indicatrices</h3>
                        <p>{{ $tip['indicators'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-[var(--color-bark)] mb-1">Lisières</h3>
                        <p>{{ $tip['edge'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-[var(--color-bark)] mb-1">Conditions météo</h3>
                        <p>{{ $tip['weather'] }}</p>
                    </div>
                    <div>
                        <h3 class="font-semibold text-[var(--color-bark)] mb-1">Exposition</h3>
                        <p>{{ $tip['exposure'] }}</p>
                    </div>
                </div>
            </div>

            {{-- Details --}}
            <div class="bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 p-6">
                <h2 class="font-display text-xl text-[var(--color-bark)] mb-4">Détails</h2>
                <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                    <div>
                        <dt class="text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Démarré le</dt>
                        <dd class="font-mono text-[var(--color-bark)] mt-1">{{ $mapGeneration->started_at?->format('d/m/Y H:i:s') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Terminé le</dt>
                        <dd class="font-mono text-[var(--color-bark)] mt-1">{{ $mapGeneration->completed_at?->format('d/m/Y H:i:s') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Contours</dt>
                        <dd class="text-[var(--color-bark)] mt-1 truncate">{{ $mapGeneration->boundariesFile?->original_filename ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Forêts</dt>
                        <dd class="text-[var(--color-bark)] mt-1 truncate">{{ $mapGeneration->forestFile?->original_filename ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Géologie</dt>
                        <dd class="text-[var(--color-bark)] mt-1 truncate">{{ $mapGeneration->geologyFile?->original_filename ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Altitude</dt>
                        <dd class="text-[var(--color-bark)] mt-1 truncate">{{ $mapGeneration->altitudeFile?->original_filename ?? 'Non fourni' }}</dd>
                    </div>
                </dl>
            </div>
        </div>

    @elseif($mapGeneration->status === \App\Enums\MapGenerationStatus::Failed)
        {{-- Failed state --}}
        <div class="bg-[var(--color-cream)] rounded-xl border border-[var(--color-clay)]/30 p-8">
            <div class="flex items-center gap-3 mb-4">
                <svg class="w-6 h-6 text-[var(--color-clay)]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                <h2 class="font-display text-xl text-[var(--color-clay)]">La génération a échoué</h2>
            </div>
            @if($mapGeneration->error_message)
                <pre class="bg-[var(--color-clay-light)] rounded-xl p-4 text-sm text-[var(--color-clay)] overflow-x-auto whitespace-pre-wrap font-mono">{{ $mapGeneration->error_message }}</pre>
            @endif
            @if($mapGeneration->processing_log)
                <details class="mt-4">
                    <summary class="text-sm text-[var(--color-bark-muted)] cursor-pointer hover:text-[var(--color-bark)] transition">Voir le log complet</summary>
                    <pre class="mt-2 bg-[var(--color-parchment-dark)] rounded-xl p-4 text-xs text-[var(--color-bark-light)] overflow-x-auto whitespace-pre-wrap font-mono">{{ $mapGeneration->processing_log }}</pre>
                </details>
            @endif
        </div>
    @endif
@endsection

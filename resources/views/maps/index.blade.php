@extends('layouts.app')

@section('title', 'Cartes générées')

@section('content')
    <div class="mb-10">
        <h1 class="font-display text-3xl text-[var(--color-bark)]">Cartes générées</h1>
        <p class="mt-2 text-[var(--color-bark-light)]">Historique des cartes de probabilité générées.</p>
    </div>

    @if($generations->count() > 0)
        <div class="bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-[var(--color-parchment-dark)] border-b border-[var(--color-bark-muted)]/15">
                    <tr>
                        <th class="px-5 py-3 text-left font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">#</th>
                        <th class="px-5 py-3 text-left font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Espèce</th>
                        <th class="px-5 py-3 text-left font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Statut</th>
                        <th class="px-5 py-3 text-left font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Date</th>
                        <th class="px-5 py-3 text-left font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Durée</th>
                        <th class="px-5 py-3 text-right font-medium text-[var(--color-bark-muted)] text-xs uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-bark-muted)]/10">
                    @foreach($generations as $gen)
                        <tr class="hover:bg-[var(--color-parchment-dark)]/50 transition">
                            <td class="px-5 py-3 font-mono text-xs text-[var(--color-bark-muted)]">{{ $gen->id }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-full" style="background-color: {{ $gen->species->color() }}"></div>
                                    <span class="text-[var(--color-bark)]">{{ $gen->species->label() }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $gen->status->cssClasses() }}">
                                    {{ $gen->status->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-[var(--color-bark-light)]">{{ $gen->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-[var(--color-bark-light)]">
                                @if($gen->started_at && $gen->completed_at)
                                    {{ $gen->started_at->diffForHumans($gen->completed_at, true) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('maps.show', $gen) }}" class="text-[var(--color-blonde)] hover:underline font-medium text-sm">Voir &rarr;</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">
            {{ $generations->links() }}
        </div>
    @else
        <div class="bg-[var(--color-cream)] rounded-xl border border-dashed border-[var(--color-bark-muted)]/30 p-16 text-center">
            <div class="text-4xl mb-4 opacity-40">🍄</div>
            <p class="text-[var(--color-bark-muted)] text-lg font-display">Aucune carte générée pour l'instant.</p>
            <p class="text-[var(--color-bark-muted)] text-sm mt-2">Commencez par importer vos données géographiques.</p>
            <a href="{{ route('home') }}" class="mt-5 inline-block text-[var(--color-blonde)] hover:underline font-medium">
                Retour à l'accueil &rarr;
            </a>
        </div>
    @endif
@endsection

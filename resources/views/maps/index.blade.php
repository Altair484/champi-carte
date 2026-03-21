@extends('layouts.app')

@section('title', 'Cartes générées')

@section('content')
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-stone-800">Cartes générées</h1>
        <p class="mt-2 text-stone-500">Historique des cartes de probabilité générées.</p>
    </div>

    @if($generations->count() > 0)
        <div class="bg-white rounded-xl border border-stone-200 overflow-hidden shadow-sm">
            <table class="w-full text-sm">
                <thead class="bg-stone-50 border-b border-stone-200">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-stone-500">#</th>
                        <th class="px-4 py-3 text-left font-medium text-stone-500">Espèce</th>
                        <th class="px-4 py-3 text-left font-medium text-stone-500">Statut</th>
                        <th class="px-4 py-3 text-left font-medium text-stone-500">Date</th>
                        <th class="px-4 py-3 text-left font-medium text-stone-500">Durée</th>
                        <th class="px-4 py-3 text-right font-medium text-stone-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($generations as $gen)
                        <tr class="hover:bg-stone-50">
                            <td class="px-4 py-3 text-stone-400">{{ $gen->id }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-3 h-3 rounded-full" style="background-color: {{ $gen->species->color() }}"></div>
                                    {{ $gen->species->label() }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $gen->status->cssClasses() }}">
                                    {{ $gen->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-stone-500">{{ $gen->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-stone-500">
                                @if($gen->started_at && $gen->completed_at)
                                    {{ $gen->started_at->diffForHumans($gen->completed_at, true) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('maps.show', $gen) }}" class="text-blue-600 hover:underline">Voir</a>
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
        <div class="bg-white rounded-xl border border-stone-200 p-12 text-center shadow-sm">
            <p class="text-stone-400 text-lg">Aucune carte générée pour l'instant.</p>
            <a href="{{ route('home') }}" class="mt-4 inline-block text-blue-600 hover:underline">
                Retour à l'accueil pour commencer
            </a>
        </div>
    @endif
@endsection

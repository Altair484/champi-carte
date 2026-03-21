@extends('layouts.app')

@section('title', 'Fichiers géographiques')

@section('content')
    <div class="mb-10">
        <h1 class="font-display text-3xl text-[var(--color-bark)]">Fichiers géographiques</h1>
        <p class="mt-2 text-[var(--color-bark-light)]">Importez les données publiques nécessaires au calcul des cartes.</p>
    </div>

    <div class="space-y-6">
        @foreach($fileTypes as $key => $ft)
            <div class="card-hover bg-[var(--color-cream)] rounded-xl border border-[var(--color-bark-muted)]/15 overflow-hidden">
                <div class="p-6">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-3xl">{{ $ft['type']->icon() }}</span>
                            <div>
                                <h2 class="font-display text-xl text-[var(--color-bark)]">{{ $ft['config']['label'] }}</h2>
                                <p class="text-sm text-[var(--color-bark-light)] mt-0.5">{{ $ft['config']['description'] }}</p>
                            </div>
                        </div>
                        @if($ft['type']->isRequired())
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-[var(--color-clay-light)] text-[var(--color-clay)]">Requis</span>
                        @else
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-[var(--color-parchment-dark)] text-[var(--color-bark-muted)]">Optionnel</span>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center gap-2 text-sm">
                        <span class="text-[var(--color-bark-muted)]">Source :</span>
                        <a href="{{ $ft['config']['url'] }}" target="_blank" rel="noopener"
                           class="text-[var(--color-blonde)] hover:underline text-xs truncate">
                            {{ $ft['config']['url'] }}
                        </a>
                    </div>

                    <p class="mt-2 text-xs text-[var(--color-bark-muted)]">
                        Formats acceptés : {{ implode(', ', array_map(fn($e) => ".{$e}", $ft['config']['extensions'])) }}
                    </p>
                </div>

                {{-- Fichiers existants --}}
                @if($ft['files']->count() > 0)
                    <div class="border-t border-[var(--color-bark-muted)]/10 bg-[var(--color-forest-light)]/30 px-6 py-4">
                        @foreach($ft['files'] as $file)
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[var(--color-forest)] inline-block"></span>
                                    <div>
                                        <p class="text-sm font-medium text-[var(--color-bark)]">{{ $file->original_filename }}</p>
                                        <p class="text-xs text-[var(--color-bark-muted)]">{{ $file->humanFileSize() }} — importé le <span class="font-mono">{{ $file->created_at->format('d/m/Y à H:i') }}</span></p>
                                    </div>
                                </div>
                                <form action="{{ route('geo-files.destroy', $file) }}" method="POST"
                                      onsubmit="return confirm('Supprimer ce fichier ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[var(--color-clay)] hover:text-red-700 text-sm font-medium transition">Supprimer</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Upload form --}}
                <div class="border-t border-dashed border-[var(--color-bark-muted)]/20 px-6 py-4 bg-[var(--color-parchment)]/50">
                    <form action="{{ route('geo-files.store') }}" method="POST" enctype="multipart/form-data"
                          class="flex items-center gap-4">
                        @csrf
                        <input type="hidden" name="type" value="{{ $key }}">
                        <label class="flex-1">
                            <input type="file" name="file" required
                                   accept="{{ implode(',', array_map(fn($e) => ".{$e}", $ft['config']['extensions'])) }}"
                                   class="block w-full text-sm text-[var(--color-bark-light)]
                                          file:mr-4 file:py-2 file:px-4
                                          file:rounded-xl file:border-0
                                          file:text-sm file:font-semibold
                                          file:bg-[var(--color-parchment-dark)] file:text-[var(--color-bark)]
                                          hover:file:bg-[var(--color-bark-muted)]/20
                                          file:cursor-pointer cursor-pointer
                                          file:transition">
                        </label>
                        <button type="submit"
                                class="btn-press px-5 py-2 bg-[var(--color-bark)] text-[var(--color-parchment)] rounded-xl text-sm font-semibold hover:bg-[var(--color-bark-light)] transition">
                            Importer
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endsection

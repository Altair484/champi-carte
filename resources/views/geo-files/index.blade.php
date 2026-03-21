@extends('layouts.app')

@section('title', 'Fichiers géographiques')

@section('content')
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-stone-800">Fichiers géographiques</h1>
        <p class="mt-2 text-stone-500">Importez les données publiques nécessaires au calcul des cartes.</p>
    </div>

    <div class="space-y-6">
        @foreach($fileTypes as $key => $ft)
            <div class="bg-white rounded-xl border border-stone-200 shadow-sm overflow-hidden">
                <div class="p-6">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-3xl">{{ $ft['type']->icon() }}</span>
                            <div>
                                <h2 class="text-lg font-semibold text-stone-800">{{ $ft['config']['label'] }}</h2>
                                <p class="text-sm text-stone-500 mt-0.5">{{ $ft['config']['description'] }}</p>
                            </div>
                        </div>
                        @if($ft['type']->isRequired())
                            <span class="px-2 py-0.5 text-xs font-medium rounded bg-amber-100 text-amber-700">Requis</span>
                        @else
                            <span class="px-2 py-0.5 text-xs font-medium rounded bg-stone-100 text-stone-500">Optionnel</span>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center gap-2 text-sm">
                        <span class="text-stone-400">Source :</span>
                        <a href="{{ $ft['config']['url'] }}" target="_blank" rel="noopener"
                           class="text-blue-600 hover:underline">
                            {{ $ft['config']['url'] }}
                        </a>
                    </div>

                    <p class="mt-2 text-xs text-stone-400">
                        Formats acceptés : {{ implode(', ', array_map(fn($e) => ".{$e}", $ft['config']['extensions'])) }}
                    </p>
                </div>

                {{-- Fichiers existants --}}
                @if($ft['files']->count() > 0)
                    <div class="border-t border-stone-100 bg-stone-50/50 px-6 py-4">
                        @foreach($ft['files'] as $file)
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <svg class="w-5 h-5 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    <div>
                                        <p class="text-sm font-medium text-stone-700">{{ $file->original_filename }}</p>
                                        <p class="text-xs text-stone-400">{{ $file->humanFileSize() }} — importé le {{ $file->created_at->format('d/m/Y à H:i') }}</p>
                                    </div>
                                </div>
                                <form action="{{ route('geo-files.destroy', $file) }}" method="POST"
                                      onsubmit="return confirm('Supprimer ce fichier ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-sm">Supprimer</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Upload form --}}
                <div class="border-t border-stone-100 px-6 py-4">
                    <form action="{{ route('geo-files.store') }}" method="POST" enctype="multipart/form-data"
                          class="flex items-center gap-4">
                        @csrf
                        <input type="hidden" name="type" value="{{ $key }}">
                        <label class="flex-1">
                            <input type="file" name="file" required
                                   accept="{{ implode(',', array_map(fn($e) => ".{$e}", $ft['config']['extensions'])) }}"
                                   class="block w-full text-sm text-stone-500
                                          file:mr-4 file:py-2 file:px-4
                                          file:rounded-lg file:border-0
                                          file:text-sm file:font-medium
                                          file:bg-stone-100 file:text-stone-700
                                          hover:file:bg-stone-200
                                          file:cursor-pointer cursor-pointer">
                        </label>
                        <button type="submit"
                                class="px-5 py-2 bg-stone-800 text-white rounded-lg text-sm font-medium hover:bg-stone-700 transition">
                            Importer
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
@endsection

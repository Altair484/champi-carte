<?php

namespace App\Http\Controllers;

use App\Enums\GeoFileType;
use App\Enums\MapGenerationStatus;
use App\Enums\Species;
use App\Jobs\ProcessMapGeneration;
use App\Models\GeoFile;
use App\Models\MapGeneration;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Enum;

class MapGenerationController extends Controller
{
    public function index()
    {
        $generations = MapGeneration::latest()->paginate(10);
        return view('maps.index', compact('generations'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'species' => ['required', 'string', new Enum(Species::class)],
        ]);

        $species = Species::from($request->input('species'));

        $boundaries = GeoFile::where('type', GeoFileType::Boundaries)->latest()->first();
        $forest = GeoFile::where('type', GeoFileType::Forest)->latest()->first();
        $geology = GeoFile::where('type', GeoFileType::Geology)->latest()->first();
        $altitude = GeoFile::where('type', GeoFileType::Altitude)->latest()->first();

        if (!$boundaries || !$forest || !$geology) {
            return back()->withErrors([
                'species' => 'Les fichiers requis (contours, forêts, géologie) doivent être importés avant de générer une carte.',
            ]);
        }

        $generation = MapGeneration::create([
            'species' => $species->value,
            'status' => MapGenerationStatus::Pending->value,
            'geo_file_boundaries_id' => $boundaries->id,
            'geo_file_forest_id' => $forest->id,
            'geo_file_geology_id' => $geology->id,
            'geo_file_altitude_id' => $altitude?->id,
        ]);

        ProcessMapGeneration::dispatch($generation);

        return redirect()->route('maps.show', $generation)
            ->with('info', 'Génération de la carte lancée. Veuillez patienter...');
    }

    public function show(MapGeneration $mapGeneration, Request $request, WeatherService $weather)
    {
        $mapGeneration->load(['boundariesFile', 'forestFile', 'geologyFile', 'altitudeFile']);
        $location = $request->query('location', WeatherService::DEFAULT_LOCATION);
        $morelWeather = $weather->getConditionsForSpecies($mapGeneration->species, $location);
        $weatherLocations = WeatherService::getLocationOptions();
        return view('maps.show', compact('mapGeneration', 'morelWeather', 'weatherLocations'));
    }

    public function weather(MapGeneration $mapGeneration, string $location, WeatherService $weather)
    {
        return response()->json(
            $weather->getConditionsForSpecies($mapGeneration->species, $location)
        );
    }

    public function status(MapGeneration $mapGeneration)
    {
        return response()->json([
            'status' => $mapGeneration->status->value,
            'status_label' => $mapGeneration->status->label(),
            'html_map_url' => $mapGeneration->html_map_path
                ? Storage::url($mapGeneration->html_map_path)
                : null,
            'png_map_url' => $mapGeneration->png_map_path
                ? Storage::url($mapGeneration->png_map_path)
                : null,
            'error_message' => $mapGeneration->error_message,
        ]);
    }
}

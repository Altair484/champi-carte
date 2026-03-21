<?php

namespace App\Http\Controllers;

use App\Enums\GeoFileType;
use App\Models\GeoFile;
use App\Models\MapGeneration;
use App\Services\WeatherService;

class HomeController extends Controller
{
    public function index(WeatherService $weather)
    {
        $latestMaps = MapGeneration::latest()->take(5)->get();

        $fileTypes = [];
        foreach (GeoFileType::cases() as $type) {
            $fileTypes[$type->value] = [
                'type' => $type,
                'file' => GeoFile::where('type', $type->value)->latest()->first(),
                'config' => config("champi.geo_file_types.{$type->value}"),
            ];
        }

        $canGenerate = collect($fileTypes)
            ->filter(fn($ft) => $ft['config']['required'] ?? false)
            ->every(fn($ft) => $ft['file'] !== null);

        $morelWeather = $weather->getMorelConditions();

        return view('home', compact('fileTypes', 'latestMaps', 'canGenerate', 'morelWeather'));
    }
}

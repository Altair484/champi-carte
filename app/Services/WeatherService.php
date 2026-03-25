<?php

namespace App\Services;

use App\Enums\Species;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherService
{
    /**
     * Available reference locations covering the study area.
     * Each has coordinates at the typical habitat altitude for each species.
     */
    public const LOCATIONS = [
        'strasbourg' => ['label' => 'Strasbourg', 'lat' => 48.57, 'lon' => 7.75, 'alt' => 140],
        'colmar' => ['label' => 'Colmar', 'lat' => 48.08, 'lon' => 7.36, 'alt' => 200],
        'mulhouse' => ['label' => 'Mulhouse', 'lat' => 47.75, 'lon' => 7.34, 'alt' => 240],
        'belfort' => ['label' => 'Belfort', 'lat' => 47.64, 'lon' => 6.86, 'alt' => 360],
        'besancon' => ['label' => 'Besançon', 'lat' => 47.24, 'lon' => 6.02, 'alt' => 250],
        'luxeuil' => ['label' => 'Luxeuil-les-Bains', 'lat' => 47.82, 'lon' => 6.38, 'alt' => 290],
        'munster' => ['label' => 'Munster (Vosges)', 'lat' => 48.04, 'lon' => 7.14, 'alt' => 380],
        'gerardmer' => ['label' => 'Gérardmer', 'lat' => 48.07, 'lon' => 6.88, 'alt' => 660],
        'saverne' => ['label' => 'Saverne', 'lat' => 48.74, 'lon' => 7.36, 'alt' => 200],
        'selestat' => ['label' => 'Sélestat', 'lat' => 48.26, 'lon' => 7.45, 'alt' => 175],
    ];

    public const DEFAULT_LOCATION = 'colmar';

    /**
     * Get conditions for a species at a specific location.
     */
    public function getConditionsForSpecies(Species $species, string $locationKey = null): array
    {
        $locationKey = $locationKey ?? self::DEFAULT_LOCATION;
        if (!isset(self::LOCATIONS[$locationKey])) {
            $locationKey = self::DEFAULT_LOCATION;
        }

        $cacheKey = "morel_weather_{$species->value}_{$locationKey}";
        return Cache::remember($cacheKey, 7200, fn() => $this->fetchConditions($species, $locationKey));
    }

    /**
     * Get generic conditions for homepage.
     */
    public function getMorelConditions(string $locationKey = null): array
    {
        return $this->getConditionsForSpecies(Species::MorillesBlondes, $locationKey);
    }

    /**
     * Get available locations for the frontend.
     */
    public static function getLocationOptions(): array
    {
        $options = [];
        foreach (self::LOCATIONS as $key => $loc) {
            $options[$key] = $loc['label'] . ' (' . $loc['alt'] . 'm)';
        }
        return $options;
    }

    private function fetchConditions(Species $species, string $locationKey): array
    {
        $loc = self::LOCATIONS[$locationKey];

        try {
            $url = 'https://api.open-meteo.com/v1/forecast'
                . '?latitude=' . $loc['lat']
                . '&longitude=' . $loc['lon']
                . '&daily=temperature_2m_max,temperature_2m_min,precipitation_sum'
                . '&hourly=soil_temperature_6cm'
                . '&past_days=14&forecast_days=3'
                . '&timezone=Europe%2FParis';
            $response = Http::timeout(10)->get($url);

            if (!$response->successful()) {
                return $this->fallback('API indisponible');
            }

            $data = $response->json();
            $daily = $data['daily'] ?? [];

            if (empty($daily['time'])) {
                return $this->fallback('Données vides');
            }

            $times = $daily['time'];
            $tempMax = $daily['temperature_2m_max'] ?? [];
            $tempMin = $daily['temperature_2m_min'] ?? [];
            $precip = $daily['precipitation_sum'] ?? [];

            // Soil temp from hourly data — compute daily max
            $hourlyTimes = $data['hourly']['time'] ?? [];
            $hourlySoil = $data['hourly']['soil_temperature_6cm'] ?? [];
            // Pre-index hourly soil temps by day in a single pass
            $soilByDay = [];
            foreach ($hourlyTimes as $hi => $ht) {
                $day = substr($ht, 0, 10);
                if (isset($hourlySoil[$hi]) && $hourlySoil[$hi] !== null) {
                    $soilByDay[$day][] = $hourlySoil[$hi];
                }
            }
            $dailySoilMax = [];
            foreach ($times as $day) {
                $temps = $soilByDay[$day] ?? [];
                $dailySoilMax[] = count($temps) > 0 ? max($temps) : null;
            }

            $today = date('Y-m-d');
            $todayIdx = array_search($today, $times);

            // Last 7 days analysis
            $last7Precip = 0;
            $last7MinTemps = [];
            $last7SoilTemps = [];
            $startIdx = max(0, ($todayIdx !== false ? $todayIdx : count($times)) - 7);
            $endIdx = $todayIdx !== false ? $todayIdx + 1 : count($times);
            for ($i = $startIdx; $i < $endIdx; $i++) {
                $last7Precip += $precip[$i] ?? 0;
                $last7MinTemps[] = $tempMin[$i] ?? 0;
                if (isset($dailySoilMax[$i]) && $dailySoilMax[$i] !== null) {
                    $last7SoilTemps[] = $dailySoilMax[$i];
                }
            }

            $avgMinTemp = count($last7MinTemps) > 0 ? array_sum($last7MinTemps) / count($last7MinTemps) : 0;
            $avgSoilTemp = count($last7SoilTemps) > 0 ? array_sum($last7SoilTemps) / count($last7SoilTemps) : 0;
            $currentTemp = $todayIdx !== false ? ($tempMax[$todayIdx] ?? null) : null;
            $currentMin = $todayIdx !== false ? ($tempMin[$todayIdx] ?? null) : null;
            $todaySoilTemp = $todayIdx !== false ? ($dailySoilMax[$todayIdx] ?? null) : null;

            $verdict = $this->computeVerdict($species, $last7Precip, $avgMinTemp, $avgSoilTemp);

            return [
                'available' => true,
                'species' => $species->value,
                'species_label' => $species->label(),
                'location_key' => $locationKey,
                'location_label' => $loc['label'],
                'location_alt' => $loc['alt'],
                'date' => $today,
                'current_temp_max' => $currentTemp,
                'current_temp_min' => $currentMin,
                'soil_temp' => $todaySoilTemp !== null ? round($todaySoilTemp, 1) : null,
                'avg_soil_temp_7d' => round($avgSoilTemp, 1),
                'precip_7d' => round($last7Precip, 1),
                'avg_min_temp_7d' => round($avgMinTemp, 1),
                'verdict' => $verdict['label'],
                'verdict_color' => $verdict['color'],
                'verdict_detail' => $verdict['detail'],
                'verdict_action' => $verdict['action'],
            ];
        } catch (\Exception $e) {
            return $this->fallback($e->getMessage());
        }
    }

    private function computeVerdict(Species $species, float $precip7d, float $avgMinTemp, float $avgSoilTemp): array
    {
        $avgSoilTemp = round($avgSoilTemp, 1);
        $avgMinTemp = round($avgMinTemp, 1);
        $precip7d = round($precip7d, 1);

        if ($species === Species::Cepes) {
            $soilMinIdeal = 15;
            $soilMinOk = 13;
            $nightMinIdeal = 10;
            $nightMinOk = 8;
            $rainMinIdeal = 40;
            $rainMinOk = 30;
            $speciesName = 'cèpes';
        } elseif ($species === Species::MorillesConiques) {
            $soilMinIdeal = 7;
            $soilMinOk = 5;
            $nightMinIdeal = 4;
            $nightMinOk = 2;
            $rainMinIdeal = 20;
            $rainMinOk = 12;
            $speciesName = 'morilles coniques';
        } else {
            $soilMinIdeal = 10;
            $soilMinOk = 8;
            $nightMinIdeal = 7;
            $nightMinOk = 5;
            $rainMinIdeal = 15;
            $rainMinOk = 10;
            $speciesName = 'morilles blondes';
        }

        $soilIdeal = $avgSoilTemp >= $soilMinIdeal;
        $soilOk = $avgSoilTemp >= $soilMinOk;
        $nightsIdeal = $avgMinTemp >= $nightMinIdeal;
        $nightsOk = $avgMinTemp >= $nightMinOk;
        $rainIdeal = $precip7d >= $rainMinIdeal;
        $rainSufficient = $precip7d >= $rainMinOk;

        // Special checks for cèpes
        $currentMonth = (int) date('n');
        if ($species === Species::Cepes && $currentMonth < 6) {
            return [
                'label' => 'Hors saison',
                'color' => 'gray',
                'detail' => "La saison des cèpes commence en juin au plus tôt, généralement fin août. Sol actuel : {$avgSoilTemp}°C.",
                'action' => 'Les cèpes sont des champignons d\'été-automne. Revenez à partir de fin août.',
            ];
        }

        if ($species === Species::Cepes && $avgSoilTemp > 20) {
            return [
                'label' => 'Sol trop chaud',
                'color' => 'orange',
                'detail' => "Sol à {$avgSoilTemp}°C (max 20°C pour les {$speciesName}). Il faut attendre un refroidissement.",
                'action' => 'Les cèpes ne fructifient pas quand le sol est trop chaud, même après la pluie. Attendez les premières nuits fraîches d\'automne.',
            ];
        }

        if ($soilIdeal && $nightsIdeal && $rainIdeal) {
            return [
                'label' => 'Foncez !',
                'color' => 'green',
                'detail' => "Sol à {$avgSoilTemp}°C, nuits douces ({$avgMinTemp}°C), {$precip7d}mm de pluie. Toutes les conditions sont réunies pour les {$speciesName}.",
                'action' => "C'est le moment idéal. Prospectez les zones les plus foncées sur la carte.",
            ];
        }

        if ($soilOk && $nightsOk && $rainSufficient) {
            return [
                'label' => 'Conditions favorables',
                'color' => 'green',
                'detail' => "Sol à {$avgSoilTemp}°C, nuits à {$avgMinTemp}°C, {$precip7d}mm de pluie. Les {$speciesName} commencent à sortir.",
                'action' => 'Les premières poussent. Concentrez-vous sur les zones les mieux notées.',
            ];
        }

        if ($soilOk && !$rainSufficient && $precip7d < 5) {
            return [
                'label' => 'En attente de pluie',
                'color' => 'orange',
                'detail' => "Sol à {$avgSoilTemp}°C mais seulement {$precip7d}mm de pluie sur 7 jours. Il manque un épisode pluvieux ({$rainMinOk}-{$rainMinIdeal}mm).",
                'action' => "Repérez vos spots mais attendez la pluie. Revenez 3-5 jours après un bon épisode.",
            ];
        }

        if ($soilOk && !$nightsOk) {
            return [
                'label' => 'Nuits trop froides',
                'color' => 'orange',
                'detail' => "Sol à {$avgSoilTemp}°C mais nuits à {$avgMinTemp}°C (besoin de >{$nightMinOk}°C). Le gel nocturne bloque la fructification.",
                'action' => 'Attendez un redoux nocturne. Surveillez les prévisions sur 3-5 jours.',
            ];
        }

        if ($soilOk) {
            $missing = [];
            if (!$nightsOk) $missing[] = "nuits à {$avgMinTemp}°C (besoin >{$nightMinOk}°C)";
            if (!$rainSufficient) $missing[] = "seulement {$precip7d}mm de pluie (besoin {$rainMinOk}mm)";
            return [
                'label' => 'Presque',
                'color' => 'yellow',
                'detail' => "Sol à {$avgSoilTemp}°C mais " . implode(', ', $missing) . '.',
                'action' => 'Patience — le sol est prêt, il manque encore un déclencheur.',
            ];
        }

        if ($avgSoilTemp < $soilMinOk) {
            $deficit = round($soilMinOk - $avgSoilTemp, 1);
            if ($species === Species::MorillesConiques && $avgSoilTemp < 3) {
                return [
                    'label' => 'Encore sous la neige',
                    'color' => 'red',
                    'detail' => "Sol à {$avgSoilTemp}°C en altitude. La fonte des neiges n'est pas terminée.",
                    'action' => 'Trop tôt en altitude. Commencez par les spots de piémont (morilles blondes).',
                ];
            }
            return [
                'label' => 'Trop tôt',
                'color' => 'red',
                'detail' => "Sol à {$avgSoilTemp}°C (besoin de {$soilMinOk}°C minimum). Encore {$deficit}°C à gagner.",
                'action' => "Comptez environ " . ceil($deficit / 0.5) . " jours de beau temps pour atteindre la bonne température.",
            ];
        }

        return [
            'label' => 'Conditions incertaines',
            'color' => 'gray',
            'detail' => "Sol {$avgSoilTemp}°C, nuits {$avgMinTemp}°C, pluie {$precip7d}mm.",
            'action' => 'Conditions mixtes. Tentez votre chance sur les meilleurs spots.',
        ];
    }

    private function fallback(string $reason): array
    {
        return [
            'available' => false,
            'error' => $reason,
            'verdict' => 'Météo indisponible',
            'verdict_color' => 'gray',
            'verdict_detail' => 'Impossible de récupérer les données météo.',
            'verdict_action' => '',
        ];
    }
}

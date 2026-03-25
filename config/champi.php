<?php

return [
    'python_path' => env('PYTHON_PATH', '/opt/geo-venv/bin/python3'),
    'scripts_path' => base_path('scripts'),
    'max_upload_size_mb' => 500,
    'map_output_path' => 'maps',

    'species' => [
        'morilles_blondes' => [
            'label' => 'Morilles blondes',
            'color' => '#F97316',
            'gradient' => ['#FFF7ED', '#FDBA74', '#F97316', '#C2410C', '#7C2D12'],
        ],
        'morilles_coniques' => [
            'label' => 'Morilles coniques',
            'color' => '#8B5CF6',
            'gradient' => ['#F5F3FF', '#C4B5FD', '#8B5CF6', '#6D28D9', '#4C1D95'],
        ],
        'cepes' => [
            'label' => 'Cèpes',
            'color' => '#92400E',
            'gradient' => ['#FFFBEB', '#FDE68A', '#D97706', '#92400E', '#451A03'],
        ],
    ],

    'geo_file_types' => [
        'boundaries' => [
            'label' => 'Contours départementaux (IGN Admin Express)',
            'description' => 'Délimite la zone aux départements 67 et 68.',
            'url' => 'https://geoservices.ign.fr/adminexpress',
            'extensions' => ['gpkg', 'geojson', 'zip', 'shp'],
            'required' => true,
        ],
        'forest' => [
            'label' => 'Essences forestières (IGN BD Forêt v2)',
            'description' => 'Identifie les forêts de feuillus et résineux.',
            'url' => 'https://geoservices.ign.fr/bdforet',
            'extensions' => ['gpkg', 'geojson', 'zip', 'shp'],
            'required' => true,
        ],
        'geology' => [
            'label' => 'Géologie des sols (BRGM BD Charm-50)',
            'description' => 'Identifie les sols calcaires, alluviaux et siliceux.',
            'url' => 'https://infoterre.brgm.fr',
            'extensions' => ['gpkg', 'geojson', 'zip', 'shp'],
            'required' => true,
        ],
        'altitude' => [
            'label' => 'Altitude / MNT (IGN RGE Alti 25m)',
            'description' => 'Améliore la précision en filtrant par altitude.',
            'url' => 'https://geoservices.ign.fr/rgealti',
            'extensions' => ['tif', 'asc', 'zip'],
            'required' => false,
        ],
    ],
];

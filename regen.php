<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

\App\Models\MapGeneration::truncate();
\Illuminate\Support\Facades\DB::table('failed_jobs')->truncate();
\Illuminate\Support\Facades\DB::table('jobs')->truncate();
\Illuminate\Support\Facades\Cache::flush();

$b = \App\Models\GeoFile::where('type', 'boundaries')->first()->id;
$f = \App\Models\GeoFile::where('type', 'forest')->first()->id;
$g = \App\Models\GeoFile::where('type', 'geology')->first()->id;

foreach (['morilles_blondes', 'morilles_coniques'] as $sp) {
    $gen = \App\Models\MapGeneration::create([
        'species' => $sp, 'status' => 'pending',
        'geo_file_boundaries_id' => $b, 'geo_file_forest_id' => $f, 'geo_file_geology_id' => $g,
    ]);
    \App\Jobs\ProcessMapGeneration::dispatch($gen);
    echo "Dispatched {$sp} #{$gen->id}\n";
}

<?php

namespace App\Models;

use App\Enums\MapGenerationStatus;
use App\Enums\Species;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapGeneration extends Model
{
    protected $fillable = [
        'species',
        'status',
        'geo_file_boundaries_id',
        'geo_file_forest_id',
        'geo_file_geology_id',
        'geo_file_altitude_id',
        'html_map_path',
        'png_map_path',
        'processing_log',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'species' => Species::class,
            'status' => MapGenerationStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function boundariesFile(): BelongsTo
    {
        return $this->belongsTo(GeoFile::class, 'geo_file_boundaries_id');
    }

    public function forestFile(): BelongsTo
    {
        return $this->belongsTo(GeoFile::class, 'geo_file_forest_id');
    }

    public function geologyFile(): BelongsTo
    {
        return $this->belongsTo(GeoFile::class, 'geo_file_geology_id');
    }

    public function altitudeFile(): BelongsTo
    {
        return $this->belongsTo(GeoFile::class, 'geo_file_altitude_id');
    }
}

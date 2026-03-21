<?php

namespace App\Models;

use App\Enums\GeoFileStatus;
use App\Enums\GeoFileType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GeoFile extends Model
{
    protected $fillable = [
        'type',
        'original_filename',
        'disk_path',
        'file_size',
        'mime_type',
        'status',
        'metadata',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'type' => GeoFileType::class,
            'status' => GeoFileStatus::class,
            'metadata' => 'array',
            'file_size' => 'integer',
        ];
    }

    public function humanFileSize(): string
    {
        $bytes = $this->file_size;
        if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 1) . ' Go';
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 1) . ' Mo';
        if ($bytes >= 1024) return number_format($bytes / 1024, 1) . ' Ko';
        return $bytes . ' o';
    }

    public function fullPath(): string
    {
        return Storage::disk('local')->path($this->disk_path);
    }
}

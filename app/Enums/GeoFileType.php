<?php

namespace App\Enums;

enum GeoFileType: string
{
    case Boundaries = 'boundaries';
    case Forest = 'forest';
    case Geology = 'geology';
    case Altitude = 'altitude';

    public function label(): string
    {
        return match($this) {
            self::Boundaries => 'Contours départementaux',
            self::Forest => 'Essences forestières',
            self::Geology => 'Géologie des sols',
            self::Altitude => 'Altitude / MNT',
        };
    }

    public function icon(): string
    {
        return match($this) {
            self::Boundaries => '🗺️',
            self::Forest => '🌲',
            self::Geology => '🪨',
            self::Altitude => '⛰️',
        };
    }

    public function isRequired(): bool
    {
        return match($this) {
            self::Altitude => false,
            default => true,
        };
    }
}

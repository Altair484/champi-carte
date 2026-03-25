<?php

namespace App\Enums;

enum Species: string
{
    case MorillesBlondes = 'morilles_blondes';
    case MorillesConiques = 'morilles_coniques';
    case Cepes = 'cepes';

    public function label(): string
    {
        return match($this) {
            self::MorillesBlondes => 'Morilles blondes',
            self::MorillesConiques => 'Morilles coniques',
            self::Cepes => 'Cèpes',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::MorillesBlondes => '#F97316',
            self::MorillesConiques => '#8B5CF6',
            self::Cepes => '#92400E',
        };
    }

    public function cssClass(): string
    {
        return match($this) {
            self::MorillesBlondes => 'text-orange-500',
            self::MorillesConiques => 'text-violet-500',
            self::Cepes => 'text-amber-800',
        };
    }
}

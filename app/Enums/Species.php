<?php

namespace App\Enums;

enum Species: string
{
    case MorillesBlondes = 'morilles_blondes';
    case MorillesConiques = 'morilles_coniques';

    public function label(): string
    {
        return match($this) {
            self::MorillesBlondes => 'Morilles blondes',
            self::MorillesConiques => 'Morilles coniques',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::MorillesBlondes => '#F97316',
            self::MorillesConiques => '#8B5CF6',
        };
    }

    public function cssClass(): string
    {
        return match($this) {
            self::MorillesBlondes => 'text-orange-500',
            self::MorillesConiques => 'text-violet-500',
        };
    }
}

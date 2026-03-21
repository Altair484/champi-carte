<?php

namespace App\Enums;

enum GeoFileStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Error = 'error';

    public function label(): string
    {
        return match($this) {
            self::Pending => 'En attente',
            self::Ready => 'Prêt',
            self::Error => 'Erreur',
        };
    }

    public function color(): string
    {
        return match($this) {
            self::Pending => 'yellow',
            self::Ready => 'green',
            self::Error => 'red',
        };
    }
}

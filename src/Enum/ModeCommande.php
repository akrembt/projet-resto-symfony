<?php

namespace App\Enum;

enum ModeCommande: string
{
    case Emporter = 'emporter';
    case Livraison = 'livraison';

    public function libelle(): string
    {
        return match ($this) {
            self::Emporter => 'À emporter',
            self::Livraison => 'Livraison',
        };
    }
}

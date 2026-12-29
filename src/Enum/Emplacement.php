<?php

namespace App\Enum;

enum Emplacement: string
{
    case Salle = 'salle';
    case Terrasse = 'terrasse';
    case Patio = 'patio';

    public function libelle(): string
    {
        return $this->name;
    }
}

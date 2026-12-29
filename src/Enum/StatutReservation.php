<?php

namespace App\Enum;

enum StatutReservation: string
{
    case EnAttente = 'en_attente';
    case Confirmee = 'confirmee';
    case Honoree = 'honoree';
    case Annulee = 'annulee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Confirmee => 'Confirmée',
            self::Honoree => 'Honorée',
            self::Annulee => 'Annulée',
        };
    }

    public function occupeLaTable(): bool
    {
        return self::Annulee !== $this && self::Honoree !== $this;
    }
}

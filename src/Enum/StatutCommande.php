<?php

namespace App\Enum;

enum StatutCommande: string
{
    case EnAttente = 'en_attente';
    case EnPreparation = 'en_preparation';
    case Prete = 'prete';
    case Terminee = 'terminee';
    case Annulee = 'annulee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::EnPreparation => 'En préparation',
            self::Prete => 'Prête',
            self::Terminee => 'Remise au client',
            self::Annulee => 'Annulée',
        };
    }

    /** @return list<self> étapes autorisées après celle-ci */
    public function suivants(): array
    {
        return match ($this) {
            self::EnAttente => [self::EnPreparation, self::Annulee],
            self::EnPreparation => [self::Prete, self::Annulee],
            self::Prete => [self::Terminee, self::Annulee],
            self::Terminee, self::Annulee => [],
        };
    }
}

<?php

namespace App\Service;

/** Jours et heures d'ouverture. */
final class Horaires
{
    public const DUREE_MINUTES = 120;
    public const JOURS_MAX = 60;
    private const JOUR_FERME = 1; // lundi
    private const SERVICES = ['Déjeuner' => ['12:00', '14:00'], 'Dîner' => ['19:00', '21:30']];

    public static function fin(\DateTimeImmutable $debut): \DateTimeImmutable
    {
        return $debut->modify('+'.self::DUREE_MINUTES.' minutes');
    }

    public static function estOuvert(\DateTimeImmutable $jour): bool
    {
        return self::JOUR_FERME !== (int) $jour->format('N');
    }

    /** Premier jour, à partir d'aujourd'hui, où il reste un créneau à venir. */
    public static function prochainJour(): \DateTimeImmutable
    {
        $jour = new \DateTimeImmutable('today');
        while (!self::estOuvert($jour) || $jour->modify(self::SERVICES['Dîner'][1]) <= new \DateTimeImmutable()) {
            $jour = $jour->modify('+1 day');
        }

        return $jour;
    }

    /**
     * Créneaux d'arrivée, toutes les 30 minutes.
     *
     * @return array<string, list<\DateTimeImmutable>> par service
     */
    public static function creneaux(\DateTimeImmutable $jour): array
    {
        if (!self::estOuvert($jour)) {
            return [];
        }
        $resultat = [];
        foreach (self::SERVICES as $nom => [$de, $a]) {
            $fin = $jour->modify($a);
            for ($t = $jour->modify($de); $t <= $fin; $t = $t->modify('+30 minutes')) {
                $resultat[$nom][] = $t;
            }
        }

        return $resultat;
    }
}

<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Entity\TableResto;
use App\Repository\ReservationRepository;
use App\Repository\TableRestoRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Trouve une table libre et enregistre la réservation. */
final class Reservateur
{
    public function __construct(
        private TableRestoRepository $tables,
        private ReservationRepository $reservations,
        private EntityManagerInterface $em,
    ) {
    }

    /** @return array<string, list<array{debut: \DateTimeImmutable, libre: bool}>> */
    public function disponibilites(\DateTimeImmutable $jour, int $personnes): array
    {
        $tables = $this->tables->pouvantAccueillir($personnes);
        $maintenant = new \DateTimeImmutable();
        $resultat = [];
        foreach (Horaires::creneaux($jour) as $service => $creneaux) {
            foreach ($creneaux as $debut) {
                $resultat[$service][] = [
                    'debut' => $debut,
                    'libre' => $debut > $maintenant && null !== $this->premiereLibre($tables, $debut),
                ];
            }
        }

        return $resultat;
    }

    /** Vérifie que la date correspond à un vrai créneau, à venir et dans la limite autorisée. */
    public function estReservable(\DateTimeImmutable $debut): bool
    {
        $maintenant = new \DateTimeImmutable();
        if ($debut <= $maintenant || $debut > $maintenant->modify('+'.(Horaires::JOURS_MAX + 1).' days')) {
            return false;
        }
        foreach (Horaires::creneaux($debut->setTime(0, 0)) as $creneaux) {
            if (\in_array($debut, $creneaux, false)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Attribue la plus petite table libre. Les tables sont verrouillées pendant l'opération
     * pour que deux clients ne puissent pas obtenir la même au même moment.
     */
    public function reserver(Reservation $r): bool
    {
        if (!$this->estReservable($r->getDebut())) {
            return false;
        }

        return $this->em->wrapInTransaction(function () use ($r): bool {
            $table = $this->premiereLibre($this->tables->pouvantAccueillir($r->getPersonnes(), true), $r->getDebut());
            if (!$table) {
                return false;
            }
            $this->em->persist($r->setTable($table));

            return true;
        });
    }

    /** @param list<TableResto> $tables */
    private function premiereLibre(array $tables, \DateTimeImmutable $debut): ?TableResto
    {
        $occupees = array_map(
            static fn (Reservation $r) => $r->getTable()->getId(),
            $this->reservations->chevauchant($debut, Horaires::fin($debut)),
        );
        foreach ($tables as $table) {
            if (!\in_array($table->getId(), $occupees, true)) {
                return $table;
            }
        }

        return null;
    }
}

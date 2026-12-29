<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\TableResto;
use App\Enum\StatutReservation;
use App\Service\Horaires;
use App\Service\Pagination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Reservation> */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Réservations actives qui touchent la période [debut, fin[.
     *
     * @return list<Reservation>
     */
    public function chevauchant(\DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.debut < :fin')->setParameter('fin', $fin)
            ->andWhere('r.debut > :avant')->setParameter('avant', $debut->modify('-'.Horaires::DUREE_MINUTES.' minutes'))
            ->andWhere('r.statut IN (:actifs)')
            ->setParameter('actifs', [StatutReservation::EnAttente->value, StatutReservation::Confirmee->value])
            ->getQuery()->getResult();
    }

    public function tableOccupee(TableResto $table, \DateTimeImmutable $debut, ?int $saufId): bool
    {
        foreach ($this->chevauchant($debut, Horaires::fin($debut)) as $r) {
            if ($r->getTable() === $table && $r->getId() !== $saufId) {
                return true;
            }
        }

        return false;
    }

    public function paginer(?StatutReservation $statut, ?\DateTimeImmutable $jour, int $page): Pagination
    {
        $qb = $this->createQueryBuilder('r')
            ->join('r.client', 'u')->addSelect('u')->join('r.table', 't')->addSelect('t')
            ->orderBy('r.debut', 'DESC')->addOrderBy('r.id', 'DESC');
        if ($statut) {
            $qb->andWhere('r.statut = :statut')->setParameter('statut', $statut->value);
        }
        if ($jour) {
            $qb->andWhere('r.debut >= :jour AND r.debut < :demain')
                ->setParameter('jour', $jour)->setParameter('demain', $jour->modify('+1 day'));
        }

        return new Pagination($qb, $page);
    }

    /** @return list<Reservation> */
    public function prochaines(int $max): array
    {
        return $this->createQueryBuilder('r')
            ->join('r.client', 'u')->addSelect('u')->join('r.table', 't')->addSelect('t')
            ->andWhere('r.debut >= :maintenant')->setParameter('maintenant', new \DateTimeImmutable())
            ->andWhere('r.statut IN (:actifs)')
            ->setParameter('actifs', [StatutReservation::EnAttente->value, StatutReservation::Confirmee->value])
            ->orderBy('r.debut', 'ASC')->setMaxResults($max)->getQuery()->getResult();
    }
}

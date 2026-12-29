<?php

namespace App\Repository;

use App\Entity\Commande;
use App\Enum\StatutCommande;
use App\Service\Pagination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Commande> */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    public function paginer(?StatutCommande $statut, string $q, int $page): Pagination
    {
        $qb = $this->createQueryBuilder('o')->join('o.client', 'u')->addSelect('u')
            ->orderBy('o.creeLe', 'DESC')->addOrderBy('o.id', 'DESC');
        if ($statut) {
            $qb->andWhere('o.statut = :statut')->setParameter('statut', $statut->value);
        }
        if ('' !== $q) {
            $qb->andWhere("LOWER(o.reference) LIKE :q ESCAPE '!' OR LOWER(CONCAT(u.prenom, ' ', u.nom)) LIKE :q ESCAPE '!'")
                ->setParameter('q', Pagination::motifLike($q));
        }

        return new Pagination($qb, $page);
    }

    /** @return list<Commande> */
    public function aTraiter(int $max): array
    {
        return $this->createQueryBuilder('o')->join('o.client', 'u')->addSelect('u')
            ->andWhere('o.statut IN (:s)')
            ->setParameter('s', [StatutCommande::EnAttente->value, StatutCommande::EnPreparation->value, StatutCommande::Prete->value])
            ->orderBy('o.creeLe', 'ASC')->setMaxResults($max)->getQuery()->getResult();
    }
}

<?php

namespace App\Repository;

use App\Entity\TableResto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<TableResto> */
class TableRestoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TableResto::class);
    }

    /**
     * Tables en service assez grandes, la plus petite d'abord.
     *
     * @return list<TableResto>
     */
    public function pouvantAccueillir(int $personnes, bool $verrouiller = false): array
    {
        $q = $this->createQueryBuilder('t')
            ->andWhere('t.enService = true')
            ->andWhere('t.places >= :n')->setParameter('n', $personnes)
            ->orderBy('t.places', 'ASC')->addOrderBy('t.numero', 'ASC')
            ->getQuery();
        if ($verrouiller) {
            $q->setLockMode(LockMode::PESSIMISTIC_WRITE);
        }

        return $q->getResult();
    }
}

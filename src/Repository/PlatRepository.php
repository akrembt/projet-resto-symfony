<?php

namespace App\Repository;

use App\Entity\Plat;
use App\Form\Model\CriteresCarte;
use App\Service\Pagination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Plat> */
class PlatRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Plat::class);
    }

    /**
     * Plats de la carte répondant aux critères du client.
     * Chaque valeur passe par setParameter() : aucune saisie n'entre dans la requête.
     *
     * @return list<Plat>
     */
    public function rechercher(CriteresCarte $c): array
    {
        $qb = $this->createQueryBuilder('p')
            ->join('p.categorie', 'c')->addSelect('c')
            ->andWhere('p.disponible = true');
        $this->filtrerTexte($qb, $c->q);

        if ($c->categorie) {
            $qb->andWhere('p.categorie = :categorie')->setParameter('categorie', $c->categorie);
        }
        if (null !== $c->prixMax) {
            $qb->andWhere('p.prix <= :max')->setParameter('max', $c->prixMax);
        }
        if ($c->vegetarien) {
            $qb->andWhere('p.vegetarien = true');
        }
        if ($c->sansPiment) {
            $qb->andWhere('p.epice = false');
        }

        match ($c->tri) {
            'prix_asc' => $qb->orderBy('p.prix', 'ASC'),
            'prix_desc' => $qb->orderBy('p.prix', 'DESC'),
            'nom' => $qb->orderBy('p.nom', 'ASC'),
            default => $qb->orderBy('c.position', 'ASC')->addOrderBy('p.nom', 'ASC'),
        };

        return $qb->getQuery()->getResult();
    }

    /** @return list<Plat> */
    public function misEnAvant(int $max): array
    {
        return $this->findBy(['misEnAvant' => true, 'disponible' => true], ['nom' => 'ASC'], $max);
    }

    public function paginer(string $q, int $page): Pagination
    {
        $qb = $this->createQueryBuilder('p')->join('p.categorie', 'c')->addSelect('c')
            ->orderBy('c.position', 'ASC')->addOrderBy('p.nom', 'ASC');
        $this->filtrerTexte($qb, $q);

        return new Pagination($qb, $page);
    }

    private function filtrerTexte(QueryBuilder $qb, ?string $q): void
    {
        if ('' !== $q = trim((string) $q)) {
            $qb->andWhere("LOWER(p.nom) LIKE :q ESCAPE '!' OR LOWER(p.description) LIKE :q ESCAPE '!'")
                ->setParameter('q', Pagination::motifLike($q));
        }
    }
}

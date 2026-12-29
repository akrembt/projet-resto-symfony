<?php

namespace App\Repository;

use App\Entity\User;
use App\Service\Pagination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/** @extends ServiceEntityRepository<User> */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException();
        }
        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->flush();
    }

    /** Les clients, sans les administrateurs. */
    public function qbClients(): QueryBuilder
    {
        return $this->createQueryBuilder('u')->andWhere('u.roles NOT LIKE :admin')->setParameter('admin', '%ROLE_ADMIN%')
            ->orderBy('u.nom', 'ASC')->addOrderBy('u.prenom', 'ASC');
    }

    public function paginerClients(string $q, int $page): Pagination
    {
        $qb = $this->qbClients();
        if ('' !== $q) {
            $qb->andWhere("LOWER(CONCAT(u.prenom, ' ', u.nom)) LIKE :q ESCAPE '!' OR LOWER(u.email) LIKE :q ESCAPE '!' OR u.telephone LIKE :q ESCAPE '!'")
                ->setParameter('q', Pagination::motifLike($q));
        }

        return new Pagination($qb, $page);
    }

    public function compterClients(): int
    {
        return (int) $this->qbClients()->select('COUNT(u.id)')->resetDQLPart('orderBy')->getQuery()->getSingleScalarResult();
    }
}

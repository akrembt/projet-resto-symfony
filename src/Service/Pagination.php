<?php

namespace App\Service;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/** Découpe une liste en pages ; à parcourir directement avec foreach ou une boucle Twig. */
final class Pagination implements \IteratorAggregate, \Countable
{
    private const PAR_PAGE = 15;

    public readonly int $page;
    public readonly int $pages;
    private Paginator $resultat;

    public function __construct(QueryBuilder $qb, int $page)
    {
        $this->resultat = new Paginator($qb->setMaxResults(self::PAR_PAGE), false);
        $this->pages = max(1, (int) ceil(\count($this->resultat) / self::PAR_PAGE));
        $this->page = min(max(1, $page), $this->pages);
        $qb->setFirstResult(($this->page - 1) * self::PAR_PAGE);
        $this->resultat = new Paginator($qb, false);
    }

    public function getIterator(): \Traversable
    {
        return $this->resultat->getIterator();
    }

    public function count(): int
    {
        return \count($this->resultat);
    }

    /** Neutralise % et _ saisis par l'utilisateur, à utiliser avec ESCAPE '!'. */
    public static function motifLike(string $q): string
    {
        return '%'.strtr(mb_strtolower($q), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }
}

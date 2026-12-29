<?php

namespace App\Service;

use App\Entity\Plat;
use App\Repository\PlatRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/** Panier conservé en session sous la forme [id du plat => quantité]. */
final class Panier
{
    public const QUANTITE_MAX = 20;
    private const CLE = 'panier';

    public function __construct(private RequestStack $requetes, private PlatRepository $plats)
    {
    }

    public function ajouter(Plat $plat, int $quantite = 1): void
    {
        $this->definir($plat->getId(), ($this->contenu()[$plat->getId()] ?? 0) + max(1, $quantite));
    }

    public function definir(int $id, int $quantite): void
    {
        $contenu = $this->contenu();
        unset($contenu[$id]);
        if ($quantite > 0) {
            $contenu[$id] = min($quantite, self::QUANTITE_MAX);
        }
        $this->requetes->getSession()->set(self::CLE, $contenu);
    }

    public function vider(): void
    {
        $this->requetes->getSession()->remove(self::CLE);
    }

    /**
     * Les prix viennent toujours de la base, jamais du navigateur.
     * Un plat devenu indisponible disparaît du panier.
     *
     * @return list<array{plat: Plat, quantite: int, sousTotal: int}>
     */
    public function lignes(): array
    {
        if (!$contenu = $this->contenu()) {
            return [];
        }
        $lignes = [];
        foreach ($this->plats->findBy(['id' => array_keys($contenu), 'disponible' => true], ['nom' => 'ASC']) as $plat) {
            $quantite = $contenu[$plat->getId()];
            $lignes[] = ['plat' => $plat, 'quantite' => $quantite, 'sousTotal' => $quantite * $plat->getPrix()];
        }

        return $lignes;
    }

    public function total(): int
    {
        return array_sum(array_column($this->lignes(), 'sousTotal'));
    }

    public function nombre(): int
    {
        return array_sum($this->contenu());
    }

    /** @return array<int, int> */
    private function contenu(): array
    {
        $requete = $this->requetes->getMainRequest();
        // Sans session existante, on évite d'en créer une juste pour afficher un panier vide.
        if (!$requete?->hasSession() || (!$requete->hasPreviousSession() && !$requete->getSession()->isStarted())) {
            return [];
        }

        return $requete->getSession()->get(self::CLE, []);
    }
}

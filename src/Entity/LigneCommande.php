<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Le nom et le prix sont recopiés : une commande passée ne change pas
 * si le plat est modifié ou retiré de la carte.
 */
#[ORM\Entity]
class LigneCommande
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Commande $commande;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Plat $plat;

    #[ORM\Column(length: 120)]
    private string $nomPlat;

    #[ORM\Column]
    private int $prixUnitaire;

    #[ORM\Column]
    private int $quantite;

    public function __construct(Commande $commande, Plat $plat, int $quantite)
    {
        $this->commande = $commande;
        $this->plat = $plat;
        $this->nomPlat = (string) $plat->getNom();
        $this->prixUnitaire = (int) $plat->getPrix();
        $this->quantite = $quantite;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommande(): Commande
    {
        return $this->commande;
    }

    public function getPlat(): ?Plat
    {
        return $this->plat;
    }

    public function getNomPlat(): string
    {
        return $this->nomPlat;
    }

    public function getPrixUnitaire(): int
    {
        return $this->prixUnitaire;
    }

    public function getQuantite(): int
    {
        return $this->quantite;
    }

    public function getSousTotal(): int
    {
        return $this->prixUnitaire * $this->quantite;
    }
}

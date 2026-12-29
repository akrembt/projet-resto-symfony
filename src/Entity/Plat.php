<?php

namespace App\Entity;

use App\Repository\PlatRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PlatRepository::class)]
#[ORM\Index(name: 'idx_plat_prix', fields: ['prix'])]
class Plat
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Donnez un nom au plat.'), Assert\Length(max: 120)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Décrivez le plat.'), Assert\Length(max: 1000)]
    private ?string $description = null;

    /** Prix en millimes (12500 = 12,500 DT) : un entier évite les erreurs d'arrondi. */
    #[ORM\Column]
    #[Assert\NotNull(message: 'Indiquez un prix.'), Assert\Range(notInRangeMessage: 'Le prix doit être compris entre 0,100 et 1 000 DT.', min: 100, max: 1000000)]
    private ?int $prix = null;

    /** Nom du fichier dans public/uploads/plats. */
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $image = null;

    #[ORM\Column]
    private bool $vegetarien = false;

    #[ORM\Column]
    private bool $epice = false;

    #[ORM\Column]
    private bool $disponible = true;

    /** Affiché sur la page d'accueil. */
    #[ORM\Column]
    private bool $misEnAvant = false;

    #[ORM\ManyToOne(inversedBy: 'plats')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez une catégorie.')]
    private ?Categorie $categorie = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPrix(): ?int
    {
        return $this->prix;
    }

    public function setPrix(?int $prix): static
    {
        $this->prix = $prix;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function isVegetarien(): bool
    {
        return $this->vegetarien;
    }

    public function setVegetarien(bool $vegetarien): static
    {
        $this->vegetarien = $vegetarien;

        return $this;
    }

    public function isEpice(): bool
    {
        return $this->epice;
    }

    public function setEpice(bool $epice): static
    {
        $this->epice = $epice;

        return $this;
    }

    public function isDisponible(): bool
    {
        return $this->disponible;
    }

    public function setDisponible(bool $disponible): static
    {
        $this->disponible = $disponible;

        return $this;
    }

    public function isMisEnAvant(): bool
    {
        return $this->misEnAvant;
    }

    public function setMisEnAvant(bool $misEnAvant): static
    {
        $this->misEnAvant = $misEnAvant;

        return $this;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): static
    {
        $this->categorie = $categorie;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->nom;
    }
}

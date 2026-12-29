<?php

namespace App\Entity;

use App\Enum\Emplacement;
use App\Repository\TableRestoRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: TableRestoRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_table_numero', fields: ['numero'])]
#[UniqueEntity(fields: ['numero'], message: 'Ce numéro de table est déjà utilisé.')]
class TableResto
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Indiquez un numéro.'), Assert\Range(min: 1, max: 999)]
    private ?int $numero = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Indiquez le nombre de places.'), Assert\Range(min: 1, max: 20)]
    private ?int $places = null;

    #[ORM\Column(length: 20, enumType: Emplacement::class)]
    private Emplacement $emplacement = Emplacement::Salle;

    /** Une table hors service n'est plus proposée à la réservation. */
    #[ORM\Column]
    private bool $enService = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumero(): ?int
    {
        return $this->numero;
    }

    public function setNumero(?int $numero): static
    {
        $this->numero = $numero;

        return $this;
    }

    public function getPlaces(): ?int
    {
        return $this->places;
    }

    public function setPlaces(?int $places): static
    {
        $this->places = $places;

        return $this;
    }

    public function getEmplacement(): Emplacement
    {
        return $this->emplacement;
    }

    public function setEmplacement(Emplacement $emplacement): static
    {
        $this->emplacement = $emplacement;

        return $this;
    }

    public function isEnService(): bool
    {
        return $this->enService;
    }

    public function setEnService(bool $enService): static
    {
        $this->enService = $enService;

        return $this;
    }

    public function __toString(): string
    {
        return \sprintf('Table %d (%s, %d places)', $this->numero, mb_strtolower($this->emplacement->libelle()), $this->places);
    }
}

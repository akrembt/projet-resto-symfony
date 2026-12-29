<?php

namespace App\Form\Model;

use App\Entity\Categorie;
use Symfony\Component\Validator\Constraints as Assert;

/** Critères de recherche choisis par le client sur la carte. */
final class CriteresCarte
{
    #[Assert\Length(max: 80)]
    public ?string $q = null;
    public ?Categorie $categorie = null;
    /** En millimes. */
    #[Assert\PositiveOrZero(message: 'Le prix ne peut pas être négatif.')]
    public ?int $prixMax = null;
    public bool $vegetarien = false;
    public bool $sansPiment = false;
    public ?string $tri = null;
}

<?php

namespace App\Entity;

use App\Enum\StatutReservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Index(name: 'idx_reservation_debut', fields: ['debut'])]
class Reservation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'reservations')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez un client.')]
    private ?User $client = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'table_resto_id', nullable: false)]
    #[Assert\NotNull(message: 'Choisissez une table.')]
    private ?TableResto $table = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Indiquez la date et l\'heure.')]
    private ?\DateTimeImmutable $debut = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Indiquez le nombre de personnes.'), Assert\Range(min: 1, max: 20)]
    private ?int $personnes = null;

    #[ORM\Column(length: 20, enumType: StatutReservation::class)]
    private StatutReservation $statut = StatutReservation::EnAttente;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Length(max: 500)]
    private ?string $note = null;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    public function __construct()
    {
        $this->creeLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getClient(): ?User
    {
        return $this->client;
    }

    public function setClient(?User $client): static
    {
        $this->client = $client;

        return $this;
    }

    public function getTable(): ?TableResto
    {
        return $this->table;
    }

    public function setTable(?TableResto $table): static
    {
        $this->table = $table;

        return $this;
    }

    public function getDebut(): ?\DateTimeImmutable
    {
        return $this->debut;
    }

    public function setDebut(?\DateTimeImmutable $debut): static
    {
        $this->debut = $debut;

        return $this;
    }

    public function getPersonnes(): ?int
    {
        return $this->personnes;
    }

    public function setPersonnes(?int $personnes): static
    {
        $this->personnes = $personnes;

        return $this;
    }

    public function getStatut(): StatutReservation
    {
        return $this->statut;
    }

    public function setStatut(StatutReservation $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getNote(): ?string
    {
        return $this->note;
    }

    public function setNote(?string $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function setCreeLe(\DateTimeImmutable $creeLe): static
    {
        $this->creeLe = $creeLe;

        return $this;
    }

    /** Le client peut annuler tant que l'heure n'est pas passée. */
    public function estAnnulable(): bool
    {
        return $this->statut->occupeLaTable() && $this->debut > new \DateTimeImmutable();
    }
}

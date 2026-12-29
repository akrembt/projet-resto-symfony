<?php

namespace App\Entity;

use App\Enum\ModeCommande;
use App\Enum\StatutCommande;
use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_commande_reference', fields: ['reference'])]
#[ORM\Index(name: 'idx_commande_cree_le', fields: ['creeLe'])]
class Commande
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 12)]
    private string $reference;

    #[ORM\ManyToOne(inversedBy: 'commandes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $client = null;

    #[ORM\Column(length: 20, enumType: ModeCommande::class)]
    private ModeCommande $mode = ModeCommande::Emporter;

    #[ORM\Column(length: 20, enumType: StatutCommande::class)]
    private StatutCommande $statut = StatutCommande::EnAttente;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $adresseLivraison = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: 'Indiquez un numéro de téléphone.')]
    #[Assert\Regex(pattern: '/^\+?[0-9 ]{8,20}$/', message: 'Le numéro ne contient que des chiffres et des espaces (8 au minimum).')]
    private ?string $telephone = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Length(max: 500)]
    private ?string $note = null;

    /** En millimes. */
    #[ORM\Column]
    private int $fraisLivraison = 0;

    /** En millimes, livraison comprise. */
    #[ORM\Column]
    private int $total = 0;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    /** @var Collection<int, LigneCommande> */
    #[ORM\OneToMany(targetEntity: LigneCommande::class, mappedBy: 'commande', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->reference = strtoupper(bin2hex(random_bytes(4)));
        $this->creeLe = new \DateTimeImmutable();
        $this->lignes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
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

    public function getMode(): ModeCommande
    {
        return $this->mode;
    }

    public function setMode(ModeCommande $mode): static
    {
        $this->mode = $mode;

        return $this;
    }

    public function getStatut(): StatutCommande
    {
        return $this->statut;
    }

    public function setStatut(StatutCommande $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getAdresseLivraison(): ?string
    {
        return $this->adresseLivraison;
    }

    public function setAdresseLivraison(?string $adresseLivraison): static
    {
        $this->adresseLivraison = $adresseLivraison;

        return $this;
    }

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(?string $telephone): static
    {
        $this->telephone = $telephone;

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

    public function getFraisLivraison(): int
    {
        return $this->fraisLivraison;
    }

    public function setFraisLivraison(int $fraisLivraison): static
    {
        $this->fraisLivraison = $fraisLivraison;

        return $this;
    }

    public function getTotal(): int
    {
        return $this->total;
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

    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function ajouterLigne(Plat $plat, int $quantite): static
    {
        $this->lignes->add(new LigneCommande($this, $plat, $quantite));

        return $this;
    }

    public function calculerTotal(): void
    {
        $this->total = $this->fraisLivraison;
        foreach ($this->lignes as $ligne) {
            $this->total += $ligne->getSousTotal();
        }
    }

    #[Assert\Callback]
    public function verifierAdresse(ExecutionContextInterface $context): void
    {
        if (ModeCommande::Livraison === $this->mode && '' === trim((string) $this->adresseLivraison)) {
            $context->buildViolation('Indiquez l\'adresse où livrer la commande.')->atPath('adresseLivraison')->addViolation();
        }
    }
}

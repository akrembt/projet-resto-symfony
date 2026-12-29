<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Reservation;
use App\Enum\StatutCommande;
use App\Enum\StatutReservation;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Chiffres du tableau de bord. Les commandes et réservations annulées ne comptent pas. */
final class Statistiques
{
    public const PERIODES = [7, 30, 90];
    private const JOURS = [1 => 'Lun.', 2 => 'Mar.', 3 => 'Mer.', 4 => 'Jeu.', 5 => 'Ven.', 6 => 'Sam.', 7 => 'Dim.'];

    public function __construct(private EntityManagerInterface $em, private UserRepository $users)
    {
    }

    /** @return array<string, mixed> */
    public function calculer(int $jours): array
    {
        $depuis = new \DateTimeImmutable('today -'.($jours - 1).' days');
        $demain = new \DateTimeImmutable('tomorrow');

        $commandes = $this->em->createQuery('SELECT o.creeLe AS date, o.total AS total FROM '.Commande::class.' o WHERE o.creeLe >= :depuis AND o.statut <> :annulee')
            ->setParameters(['depuis' => $depuis, 'annulee' => StatutCommande::Annulee->value])->getArrayResult();
        $parJour = [];
        for ($j = $depuis; $j < $demain; $j = $j->modify('+1 day')) {
            $parJour[$j->format('d/m')] = 0;
        }
        foreach ($commandes as $c) {
            $parJour[$c['date']->format('d/m')] += $c['total'];
        }

        $plats = $this->em->createQuery('SELECT l.nomPlat AS nom, SUM(l.quantite) AS n FROM '.LigneCommande::class.' l JOIN l.commande o WHERE o.creeLe >= :depuis AND o.statut <> :annulee GROUP BY l.nomPlat ORDER BY n DESC, l.nomPlat ASC')
            ->setParameters(['depuis' => $depuis, 'annulee' => StatutCommande::Annulee->value])->setMaxResults(6)->getArrayResult();

        $reservations = $this->em->createQuery('SELECT r.debut AS debut, r.personnes AS personnes FROM '.Reservation::class.' r WHERE r.debut >= :depuis AND r.debut < :demain AND r.statut <> :annulee')
            ->setParameters(['depuis' => $depuis, 'demain' => $demain, 'annulee' => StatutReservation::Annulee->value])->getArrayResult();
        // Le restaurant est fermé le lundi : ce jour n'est pas affiché.
        $couverts = array_fill_keys(\array_slice(self::JOURS, 1), 0);
        foreach ($reservations as $r) {
            $jour = self::JOURS[(int) $r['debut']->format('N')];
            $couverts[$jour] = ($couverts[$jour] ?? 0) + $r['personnes'];
        }

        $statuts = [];
        $comptes = array_column($this->em->createQuery('SELECT o.statut AS statut, COUNT(o.id) AS n FROM '.Commande::class.' o WHERE o.creeLe >= :depuis GROUP BY o.statut')
            ->setParameter('depuis', $depuis)->getScalarResult(), 'n', 'statut');
        foreach (StatutCommande::cases() as $s) {
            $statuts[] = ['statut' => $s, 'nombre' => (int) ($comptes[$s->value] ?? 0)];
        }

        $ca = array_sum(array_column($commandes, 'total'));
        $n = \count($commandes);

        return [
            'chiffreAffaires' => $ca,
            'nbCommandes' => $n,
            'panierMoyen' => $n ? intdiv($ca, $n) : 0,
            'couvertsReserves' => array_sum($couverts),
            'nbClients' => $this->users->compterClients(),
            'parJour' => $parJour,
            'plats' => array_map('intval', array_column($plats, 'n', 'nom')),
            'couverts' => $couverts,
            'statuts' => $statuts,
        ];
    }
}

<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\User;
use App\Service\Horaires;
use App\Service\Reservateur;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/reserver')]
final class ReservationController extends AbstractController
{
    use VerifieCsrf;

    public function __construct(private Reservateur $reservateur)
    {
    }

    /** Étape 1 : choisir le jour, le nombre de personnes et un créneau libre. */
    #[Route('', name: 'app_reserver', methods: ['GET'])]
    public function creneaux(Request $request): Response
    {
        $min = new \DateTimeImmutable('today');
        $max = $min->modify('+'.Horaires::JOURS_MAX.' days');
        $jour = $this->lireDate($request->query->getString('date'), '!Y-m-d') ?? Horaires::prochainJour();
        $jour = max($min, min($max, $jour));
        $personnes = max(1, min(20, (int) $request->query->getString('personnes', '2')));

        return $this->render('reservation/creneaux.html.twig', [
            'jour' => $jour, 'min' => $min, 'max' => $max, 'personnes' => $personnes,
            'ouvert' => Horaires::estOuvert($jour),
            'services' => $this->reservateur->disponibilites($jour, $personnes),
        ]);
    }

    /** Étape 2 : vérifier puis confirmer (il faut être connecté). */
    #[Route('/confirmer', name: 'app_reserver_confirmer', methods: ['GET', 'POST'])]
    public function confirmer(Request $request, #[CurrentUser] User $user): Response
    {
        $debut = $this->lireDate($request->query->getString('debut'), '!Y-m-d\TH:i');
        $personnes = (int) $request->query->getString('personnes');
        if (!$debut || $personnes < 1 || $personnes > 20 || !$this->reservateur->estReservable($debut)) {
            $this->addFlash('danger', 'Ce créneau n\'est pas réservable. Choisissez-en un autre.');

            return $this->redirectToRoute('app_reserver');
        }

        if ($request->isMethod('POST')) {
            $this->verifierCsrf($request, 'reserver');
            $note = mb_substr(trim($request->request->getString('note')), 0, 500);
            $reservation = (new Reservation())->setClient($user)->setDebut($debut)->setPersonnes($personnes)->setNote($note ?: null);
            if ($this->reservateur->reserver($reservation)) {
                $this->addFlash('success', 'Demande de réservation envoyée. Le restaurant va la confirmer.');

                return $this->redirectToRoute('app_compte_reservations');
            }
            $this->addFlash('danger', 'Ce créneau vient d\'être pris. Choisissez-en un autre.');

            return $this->redirectToRoute('app_reserver', ['date' => $debut->format('Y-m-d'), 'personnes' => $personnes]);
        }

        return $this->render('reservation/confirmer.html.twig', ['debut' => $debut, 'personnes' => $personnes]);
    }

    private function lireDate(string $valeur, string $format): ?\DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat($format, $valeur);

        return $d && $d->format(ltrim($format, '!')) === $valeur ? $d : null;
    }
}

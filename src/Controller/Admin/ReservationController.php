<?php

namespace App\Controller\Admin;

use App\Controller\VerifieCsrf;
use App\Entity\Reservation;
use App\Enum\StatutReservation;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/reservations')]
final class ReservationController extends AbstractController
{
    use VerifieCsrf;

    public function __construct(private EntityManagerInterface $em, private ReservationRepository $reservations)
    {
    }

    #[Route('', name: 'admin_reservation', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $statut = StatutReservation::tryFrom($request->query->getString('statut'));
        $jour = \DateTimeImmutable::createFromFormat('!Y-m-d', $request->query->getString('jour')) ?: null;

        return $this->render('admin/reservation/index.html.twig', [
            'statut' => $statut, 'jour' => $jour, 'statuts' => StatutReservation::cases(),
            'reservations' => $this->reservations->paginer($statut, $jour, (int) $request->query->getString('page', '1')),
        ]);
    }

    #[Route('/ajouter', name: 'admin_reservation_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request): Response
    {
        $reservation = new Reservation();
        $form = $this->createForm(ReservationType::class, $reservation)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $this->tableConvient($form, $reservation)) {
            $this->em->persist($reservation);
            $this->em->flush();
            $this->addFlash('success', 'Réservation ajoutée.');

            return $this->redirectToRoute('admin_reservation');
        }

        return $this->render('admin/reservation/formulaire.html.twig', ['form' => $form, 'reservation' => $reservation]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'admin_reservation_modifier', methods: ['GET', 'POST'])]
    public function modifier(Reservation $reservation, Request $request): Response
    {
        $form = $this->createForm(ReservationType::class, $reservation)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $this->tableConvient($form, $reservation)) {
            $this->em->flush();
            $this->addFlash('success', 'Réservation modifiée.');

            return $this->redirectToRoute('admin_reservation');
        }

        return $this->render('admin/reservation/formulaire.html.twig', ['form' => $form, 'reservation' => $reservation]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_reservation_supprimer', methods: ['POST'])]
    public function supprimer(Reservation $reservation, Request $request): Response
    {
        $this->verifierCsrf($request, 'supprimer');
        $this->em->remove($reservation);
        $this->em->flush();
        $this->addFlash('success', 'Réservation supprimée.');

        return $this->redirectToRoute('admin_reservation');
    }

    private function tableConvient(FormInterface $form, Reservation $r): bool
    {
        if (!$r->getStatut()->occupeLaTable()) {
            return true;
        }
        if ($r->getPersonnes() > $r->getTable()->getPlaces()) {
            $form->get('table')->addError(new FormError('Cette table est trop petite pour ce nombre de personnes.'));
        } elseif ($this->reservations->tableOccupee($r->getTable(), $r->getDebut(), $r->getId())) {
            $form->get('table')->addError(new FormError('Cette table est déjà réservée à moins de deux heures de ce créneau.'));
        }

        return $form->isValid();
    }

    #[Route('/{id<\d+>}/confirmer', name: 'admin_reservation_confirmer', methods: ['POST'])]
    public function confirmer(Reservation $reservation, Request $request): Response
    {
        $this->verifierCsrf($request, 'confirmer');
        if (StatutReservation::EnAttente === $reservation->getStatut()) {
            $reservation->setStatut(StatutReservation::Confirmee);
            $this->em->flush();
            $this->addFlash('success', 'Réservation confirmée.');
        }

        return $this->redirectToRoute('admin_reservation');
    }
}

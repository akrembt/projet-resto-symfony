<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutCommande;
use App\Enum\StatutReservation;
use App\Form\MotDePasseType;
use App\Form\ProfilType;
use App\Security\ProprietaireVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/compte')]
#[IsGranted('ROLE_USER')]
final class CompteController extends AbstractController
{
    use VerifieCsrf;

    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'app_compte', methods: ['GET', 'POST'])]
    public function profil(Request $request, #[CurrentUser] User $user): Response
    {
        $form = $this->createForm(ProfilType::class, $user)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Informations enregistrées.');

            return $this->redirectToRoute('app_compte');
        }
        if ($form->isSubmitted()) {
            // Reprend les vraies valeurs pour que la session ne garde pas une saisie refusée.
            $reponse = $this->render('compte/profil.html.twig', ['form' => $form]);
            $this->em->refresh($user);

            return $reponse;
        }

        return $this->render('compte/profil.html.twig', ['form' => $form]);
    }

    #[Route('/mot-de-passe', name: 'app_compte_mdp', methods: ['GET', 'POST'])]
    public function motDePasse(Request $request, #[CurrentUser] User $user, UserPasswordHasherInterface $hasher, Security $security): Response
    {
        $form = $this->createForm(MotDePasseType::class, null, ['demander_actuel' => true])->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user->setPassword($hasher->hashPassword($user, $form->get('nouveau')->getData()));
            $this->em->flush();
            // Les autres appareils sont déconnectés ; celui-ci reste connecté.
            $security->login($user, 'form_login', 'main');
            $this->addFlash('success', 'Mot de passe modifié.');

            return $this->redirectToRoute('app_compte');
        }

        return $this->render('compte/mot_de_passe.html.twig', ['form' => $form]);
    }

    #[Route('/commandes', name: 'app_compte_commandes', methods: ['GET'])]
    public function commandes(#[CurrentUser] User $user): Response
    {
        return $this->render('compte/commandes.html.twig', ['commandes' => $user->getCommandes()]);
    }

    #[Route('/commandes/{reference}', name: 'app_compte_commande', methods: ['GET'])]
    #[IsGranted(ProprietaireVoter::PROPRIETAIRE, 'commande', statusCode: 404)]
    public function commande(#[MapEntity(mapping: ['reference' => 'reference'])] Commande $commande): Response
    {
        return $this->render('compte/commande.html.twig', ['commande' => $commande]);
    }

    #[Route('/commandes/{reference}/annuler', name: 'app_compte_commande_annuler', methods: ['POST'])]
    #[IsGranted(ProprietaireVoter::PROPRIETAIRE, 'commande', statusCode: 404)]
    public function annulerCommande(#[MapEntity(mapping: ['reference' => 'reference'])] Commande $commande, Request $request): Response
    {
        $this->verifierCsrf($request, 'annuler-commande');
        if (StatutCommande::EnAttente === $commande->getStatut()) {
            $commande->setStatut(StatutCommande::Annulee);
            $this->em->flush();
            $this->addFlash('success', 'Commande annulée.');
        } else {
            $this->addFlash('danger', 'La préparation a commencé : appelez le restaurant pour annuler.');
        }

        return $this->redirectToRoute('app_compte_commande', ['reference' => $commande->getReference()]);
    }

    #[Route('/reservations', name: 'app_compte_reservations', methods: ['GET'])]
    public function reservations(#[CurrentUser] User $user): Response
    {
        return $this->render('compte/reservations.html.twig', ['reservations' => $user->getReservations()]);
    }

    #[Route('/reservations/{id<\d+>}/annuler', name: 'app_compte_reservation_annuler', methods: ['POST'])]
    #[IsGranted(ProprietaireVoter::PROPRIETAIRE, 'reservation', statusCode: 404)]
    public function annulerReservation(Reservation $reservation, Request $request): Response
    {
        $this->verifierCsrf($request, 'annuler-reservation');
        if ($reservation->estAnnulable()) {
            $reservation->setStatut(StatutReservation::Annulee);
            $this->em->flush();
            $this->addFlash('success', 'Réservation annulée.');
        }

        return $this->redirectToRoute('app_compte_reservations');
    }
}

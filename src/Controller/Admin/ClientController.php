<?php

namespace App\Controller\Admin;

use App\Controller\VerifieCsrf;
use App\Entity\User;
use App\Form\ProfilType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/clients')]
final class ClientController extends AbstractController
{
    use VerifieCsrf;

    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher)
    {
    }

    #[Route('', name: 'admin_client', methods: ['GET'])]
    public function index(Request $request, UserRepository $users): Response
    {
        return $this->render('admin/client/index.html.twig', [
            'q' => $q = trim($request->query->getString('q')),
            'clients' => $users->paginerClients($q, (int) $request->query->getString('page', '1')),
        ]);
    }

    #[Route('/ajouter', name: 'admin_client_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request): Response
    {
        $client = new User();
        $form = $this->createForm(ProfilType::class, $client, ['avec_mot_de_passe' => true, 'admin' => true])->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $this->enregistrerMotDePasse($form, $client)) {
            $this->em->persist($client);
            $this->em->flush();
            $this->addFlash('success', 'Client ajouté.');

            return $this->redirectToRoute('admin_client');
        }

        return $this->render('admin/client/formulaire.html.twig', ['form' => $form, 'client' => $client]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'admin_client_modifier', methods: ['GET', 'POST'])]
    public function modifier(User $client, Request $request): Response
    {
        $this->refuserAdmin($client);
        $form = $this->createForm(ProfilType::class, $client, ['admin' => true])->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $this->enregistrerMotDePasse($form, $client)) {
            $this->em->flush();
            $this->addFlash('success', 'Client modifié.');

            return $this->redirectToRoute('admin_client');
        }

        return $this->render('admin/client/formulaire.html.twig', ['form' => $form, 'client' => $client]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_client_supprimer', methods: ['POST'])]
    public function supprimer(User $client, Request $request): Response
    {
        $this->refuserAdmin($client);
        $this->verifierCsrf($request, 'supprimer');
        if (!$client->getCommandes()->isEmpty() || !$client->getReservations()->isEmpty()) {
            $this->addFlash('danger', 'Ce client a un historique. Désactivez son compte au lieu de le supprimer.');

            return $this->redirectToRoute('admin_client');
        }

        $this->em->remove($client);
        $this->em->flush();
        $this->addFlash('success', 'Client supprimé.');

        return $this->redirectToRoute('admin_client');
    }

    #[Route('/{id<\d+>}', name: 'admin_client_voir', methods: ['GET'])]
    public function voir(User $client): Response
    {
        $this->refuserAdmin($client);

        return $this->render('admin/client/voir.html.twig', ['client' => $client]);
    }

    private function enregistrerMotDePasse(FormInterface $form, User $client): bool
    {
        if ($form->has('motDePasse')) {
            $client->setPassword($this->hasher->hashPassword($client, $form->get('motDePasse')->get('nouveau')->getData()));
        }

        return true;
    }

    /** Cette partie ne gère que les clients : un compte administrateur n'y est pas modifiable. */
    private function refuserAdmin(User $user): void
    {
        if ($user->isAdmin()) {
            throw $this->createNotFoundException();
        }
    }
}

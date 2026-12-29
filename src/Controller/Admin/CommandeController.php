<?php

namespace App\Controller\Admin;

use App\Controller\VerifieCsrf;
use App\Entity\Commande;
use App\Enum\StatutCommande;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Les commandes sont créées par les clients ; l'administrateur les suit et les fait avancer. */
#[Route('/admin/commandes')]
final class CommandeController extends AbstractController
{
    use VerifieCsrf;

    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'admin_commande', methods: ['GET'])]
    public function index(Request $request, CommandeRepository $commandes): Response
    {
        $statut = StatutCommande::tryFrom($request->query->getString('statut'));
        $q = trim($request->query->getString('q'));

        return $this->render('admin/commande/index.html.twig', [
            'statut' => $statut, 'q' => $q, 'statuts' => StatutCommande::cases(),
            'commandes' => $commandes->paginer($statut, $q, (int) $request->query->getString('page', '1')),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'admin_commande_voir', methods: ['GET'])]
    public function voir(Commande $commande): Response
    {
        return $this->render('admin/commande/voir.html.twig', ['commande' => $commande]);
    }

    #[Route('/{id<\d+>}/statut', name: 'admin_commande_statut', methods: ['POST'])]
    public function changerStatut(Commande $commande, Request $request): Response
    {
        $this->verifierCsrf($request, 'statut');
        $statut = StatutCommande::tryFrom($request->request->getString('statut'));
        if ($statut && \in_array($statut, $commande->getStatut()->suivants(), true)) {
            $commande->setStatut($statut);
            $this->em->flush();
            $this->addFlash('success', 'Statut : '.mb_strtolower($statut->libelle()).'.');
        } else {
            $this->addFlash('danger', 'Ce changement de statut n\'est pas possible.');
        }

        return $this->redirectToRoute('admin_commande_voir', ['id' => $commande->getId()]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_commande_supprimer', methods: ['POST'])]
    public function supprimer(Commande $commande, Request $request): Response
    {
        $this->verifierCsrf($request, 'supprimer');
        if (StatutCommande::Annulee !== $commande->getStatut()) {
            $this->addFlash('danger', 'Seule une commande annulée peut être supprimée.');

            return $this->redirectToRoute('admin_commande_voir', ['id' => $commande->getId()]);
        }
        $this->em->remove($commande);
        $this->em->flush();
        $this->addFlash('success', 'Commande supprimée.');

        return $this->redirectToRoute('admin_commande');
    }
}

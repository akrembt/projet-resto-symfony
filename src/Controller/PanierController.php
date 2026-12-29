<?php

namespace App\Controller;

use App\Entity\Plat;
use App\Service\Panier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/panier')]
final class PanierController extends AbstractController
{
    use VerifieCsrf;

    public function __construct(private Panier $panier)
    {
    }

    #[Route('', name: 'app_panier', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('panier.html.twig', ['lignes' => $this->panier->lignes(), 'total' => $this->panier->total()]);
    }

    #[Route('/ajouter/{id<\d+>}', name: 'app_panier_ajouter', methods: ['POST'])]
    public function ajouter(Plat $plat, Request $request): Response
    {
        $this->verifierCsrf($request, 'panier');
        if ($plat->isDisponible()) {
            $this->panier->ajouter($plat, (int) $request->request->get('quantite', 1));
            $this->addFlash('success', \sprintf('%s ajouté au panier.', $plat->getNom()));
        } else {
            $this->addFlash('danger', \sprintf('%s n\'est plus disponible.', $plat->getNom()));
        }

        // Retour à la page d'origine, seulement si elle appartient à notre site.
        $origine = (string) $request->headers->get('referer');
        $sur = str_starts_with($origine, $request->getSchemeAndHttpHost().'/');

        return $sur ? $this->redirect($origine) : $this->redirectToRoute('app_carte');
    }

    #[Route('/modifier/{id<\d+>}', name: 'app_panier_modifier', methods: ['POST'])]
    public function modifier(int $id, Request $request): Response
    {
        $this->verifierCsrf($request, 'panier');
        $this->panier->definir($id, (int) $request->request->get('quantite', 0));

        return $this->redirectToRoute('app_panier');
    }
}

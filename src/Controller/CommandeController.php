<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\User;
use App\Enum\ModeCommande;
use App\Form\CommandeType;
use App\Service\Panier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class CommandeController extends AbstractController
{
    public const FRAIS_LIVRAISON = 4000;

    #[Route('/commande', name: 'app_commande', methods: ['GET', 'POST'])]
    public function valider(Request $request, Panier $panier, EntityManagerInterface $em, #[CurrentUser] User $user): Response
    {
        $lignes = $panier->lignes();
        if (!$lignes) {
            return $this->redirectToRoute('app_panier');
        }

        $commande = (new Commande())->setClient($user)->setTelephone($user->getTelephone())->setAdresseLivraison($user->getAdresse());
        $form = $this->createForm(CommandeType::class, $commande)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (ModeCommande::Livraison === $commande->getMode()) {
                $commande->setFraisLivraison(self::FRAIS_LIVRAISON);
            } else {
                $commande->setAdresseLivraison(null);
            }
            foreach ($lignes as $l) {
                $commande->ajouterLigne($l['plat'], $l['quantite']);
            }
            $commande->calculerTotal();
            $em->persist($commande);
            $em->flush();
            $panier->vider();
            $this->addFlash('success', 'Commande envoyée. Suivez sa préparation ici.');

            return $this->redirectToRoute('app_compte_commande', ['reference' => $commande->getReference()]);
        }

        return $this->render('commande.html.twig', [
            'form' => $form, 'lignes' => $lignes, 'total' => $panier->total(), 'frais' => self::FRAIS_LIVRAISON,
        ]);
    }
}

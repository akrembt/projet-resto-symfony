<?php

namespace App\Controller\Admin;

use App\Controller\VerifieCsrf;
use App\Entity\Categorie;
use App\Form\CategorieType;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/categories')]
final class CategorieController extends AbstractController
{
    use VerifieCsrf;

    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'admin_categorie', methods: ['GET'])]
    public function index(CategorieRepository $categories): Response
    {
        return $this->render('admin/categorie/index.html.twig', ['categories' => $categories->ordonnees()]);
    }

    #[Route('/ajouter', name: 'admin_categorie_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request): Response
    {
        $categorie = new Categorie();
        $form = $this->createForm(CategorieType::class, $categorie)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($categorie);
            $this->em->flush();
            $this->addFlash('success', 'Catégorie ajoutée.');

            return $this->redirectToRoute('admin_categorie');
        }

        return $this->render('admin/categorie/formulaire.html.twig', ['form' => $form, 'categorie' => $categorie]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'admin_categorie_modifier', methods: ['GET', 'POST'])]
    public function modifier(Categorie $categorie, Request $request): Response
    {
        $form = $this->createForm(CategorieType::class, $categorie)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Catégorie modifiée.');

            return $this->redirectToRoute('admin_categorie');
        }

        return $this->render('admin/categorie/formulaire.html.twig', ['form' => $form, 'categorie' => $categorie]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_categorie_supprimer', methods: ['POST'])]
    public function supprimer(Categorie $categorie, Request $request): Response
    {
        $this->verifierCsrf($request, 'supprimer');
        if (!$categorie->getPlats()->isEmpty()) {
            $this->addFlash('danger', 'Déplacez ou supprimez d\'abord les plats de cette catégorie.');

            return $this->redirectToRoute('admin_categorie');
        }

        $this->em->remove($categorie);
        $this->em->flush();
        $this->addFlash('success', 'Catégorie supprimée.');

        return $this->redirectToRoute('admin_categorie');
    }
}

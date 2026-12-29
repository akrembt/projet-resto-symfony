<?php

namespace App\Controller\Admin;

use App\Controller\VerifieCsrf;
use App\Entity\Reservation;
use App\Entity\TableResto;
use App\Form\TableRestoType;
use App\Repository\TableRestoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/tables')]
final class TableRestoController extends AbstractController
{
    use VerifieCsrf;

    public function __construct(private EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'admin_table', methods: ['GET'])]
    public function index(TableRestoRepository $tables): Response
    {
        return $this->render('admin/table/index.html.twig', ['tables' => $tables->findBy([], ['numero' => 'ASC'])]);
    }

    #[Route('/ajouter', name: 'admin_table_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request): Response
    {
        $table = new TableResto();
        $form = $this->createForm(TableRestoType::class, $table)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($table);
            $this->em->flush();
            $this->addFlash('success', 'Table ajoutée.');

            return $this->redirectToRoute('admin_table');
        }

        return $this->render('admin/table/formulaire.html.twig', ['form' => $form, 'table' => $table]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'admin_table_modifier', methods: ['GET', 'POST'])]
    public function modifier(TableResto $table, Request $request): Response
    {
        $form = $this->createForm(TableRestoType::class, $table)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->flush();
            $this->addFlash('success', 'Table modifiée.');

            return $this->redirectToRoute('admin_table');
        }

        return $this->render('admin/table/formulaire.html.twig', ['form' => $form, 'table' => $table]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_table_supprimer', methods: ['POST'])]
    public function supprimer(TableResto $table, Request $request): Response
    {
        $this->verifierCsrf($request, 'supprimer');
        if ($this->em->getRepository(Reservation::class)->count(['table' => $table])) {
            $this->addFlash('danger', 'Cette table a des réservations. Mettez-la hors service au lieu de la supprimer.');

            return $this->redirectToRoute('admin_table');
        }

        $this->em->remove($table);
        $this->em->flush();
        $this->addFlash('success', 'Table supprimée.');

        return $this->redirectToRoute('admin_table');
    }
}

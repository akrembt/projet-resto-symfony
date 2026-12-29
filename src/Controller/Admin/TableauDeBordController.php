<?php

namespace App\Controller\Admin;

use App\Repository\CommandeRepository;
use App\Repository\ReservationRepository;
use App\Service\Statistiques;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TableauDeBordController extends AbstractController
{
    #[Route('/admin', name: 'admin_accueil', methods: ['GET'])]
    public function index(Request $request, Statistiques $stats, CommandeRepository $commandes, ReservationRepository $reservations): Response
    {
        $periode = (int) $request->query->getString('periode', '30');
        if (!\in_array($periode, Statistiques::PERIODES, true)) {
            $periode = 30;
        }

        return $this->render('admin/tableau_de_bord.html.twig', [
            'periode' => $periode, 'periodes' => Statistiques::PERIODES, 'stats' => $stats->calculer($periode),
            'commandes' => $commandes->aTraiter(6), 'reservations' => $reservations->prochaines(6),
        ]);
    }
}

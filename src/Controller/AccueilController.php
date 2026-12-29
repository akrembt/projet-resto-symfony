<?php

namespace App\Controller;

use App\Repository\PlatRepository;
use App\Service\Horaires;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AccueilController extends AbstractController
{
    #[Route('/', name: 'app_accueil', methods: ['GET'])]
    public function index(PlatRepository $plats): Response
    {
        return $this->render('accueil.html.twig', ['plats' => $plats->misEnAvant(6), 'prochainJour' => Horaires::prochainJour()]);
    }
}

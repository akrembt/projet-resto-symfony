<?php

namespace App\Controller;

use App\Entity\Plat;
use App\Form\CriteresCarteType;
use App\Form\Model\CriteresCarte;
use App\Repository\PlatRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CarteController extends AbstractController
{
    #[Route('/carte', name: 'app_carte', methods: ['GET'])]
    public function index(Request $request, PlatRepository $plats): Response
    {
        $criteres = new CriteresCarte();
        $form = $this->createForm(CriteresCarteType::class, $criteres)->handleRequest($request);
        $valide = !$form->isSubmitted() || $form->isValid();

        return $this->render('carte/index.html.twig', [
            'form' => $form,
            'plats' => $valide ? $plats->rechercher($criteres) : [],
            'parCategorie' => null === $criteres->tri,
        ], new Response(status: $valide ? 200 : 422));
    }

    #[Route('/carte/{id<\d+>}', name: 'app_plat', methods: ['GET'])]
    public function plat(Plat $plat): Response
    {
        return $this->render('carte/plat.html.twig', ['plat' => $plat]);
    }
}

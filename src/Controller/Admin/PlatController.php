<?php

namespace App\Controller\Admin;

use App\Controller\VerifieCsrf;
use App\Entity\Plat;
use App\Form\PlatType;
use App\Repository\PlatRepository;
use App\Service\ImagePlat;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/plats')]
final class PlatController extends AbstractController
{
    use VerifieCsrf;

    public function __construct(private EntityManagerInterface $em, private ImagePlat $images)
    {
    }

    #[Route('', name: 'admin_plat', methods: ['GET'])]
    public function index(Request $request, PlatRepository $plats): Response
    {
        return $this->render('admin/plat/index.html.twig', [
            'q' => $q = trim($request->query->getString('q')),
            'plats' => $plats->paginer($q, (int) $request->query->getString('page', '1')),
        ]);
    }

    #[Route('/ajouter', name: 'admin_plat_ajouter', methods: ['GET', 'POST'])]
    public function ajouter(Request $request): Response
    {
        $plat = new Plat();
        $form = $this->createForm(PlatType::class, $plat, ['photo_obligatoire' => true])->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $this->enregistrerPhoto($form, $plat)) {
            $this->em->persist($plat);
            $this->em->flush();
            $this->addFlash('success', 'Plat ajouté.');

            return $this->redirectToRoute('admin_plat');
        }

        return $this->render('admin/plat/formulaire.html.twig', ['form' => $form, 'plat' => $plat]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'admin_plat_modifier', methods: ['GET', 'POST'])]
    public function modifier(Plat $plat, Request $request): Response
    {
        $form = $this->createForm(PlatType::class, $plat, ['photo_obligatoire' => null === $plat->getImage()])->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid() && $this->enregistrerPhoto($form, $plat)) {
            $this->em->flush();
            $this->addFlash('success', 'Plat modifié.');

            return $this->redirectToRoute('admin_plat');
        }

        return $this->render('admin/plat/formulaire.html.twig', ['form' => $form, 'plat' => $plat]);
    }

    #[Route('/{id<\d+>}/supprimer', name: 'admin_plat_supprimer', methods: ['POST'])]
    public function supprimer(Plat $plat, Request $request): Response
    {
        $this->verifierCsrf($request, 'supprimer');
        $this->em->remove($plat);
        $this->em->flush();
        $this->images->supprimer($plat->getImage());
        $this->addFlash('success', 'Plat supprimé.');

        return $this->redirectToRoute('admin_plat');
    }

    /** Remplace la photo si une nouvelle a été envoyée. */
    private function enregistrerPhoto(FormInterface $form, Plat $plat): bool
    {
        if ($photo = $form->get('photo')->getData()) {
            $ancienne = $plat->getImage();
            $plat->setImage($this->images->enregistrer($photo));
            $this->images->supprimer($ancienne);
        }

        return true;
    }
}

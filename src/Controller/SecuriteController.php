<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ProfilType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecuriteController extends AbstractController
{
    #[Route('/connexion', name: 'app_connexion', methods: ['GET', 'POST'])]
    public function connexion(AuthenticationUtils $utils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_apres_connexion');
        }

        return $this->render('securite/connexion.html.twig', [
            'dernierEmail' => $utils->getLastUsername(), 'erreur' => $utils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/bienvenue', name: 'app_apres_connexion', methods: ['GET'])]
    public function apresConnexion(): Response
    {
        return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'admin_accueil' : 'app_accueil');
    }

    #[Route('/inscription', name: 'app_inscription', methods: ['GET', 'POST'])]
    public function inscription(Request $request, UserPasswordHasherInterface $hasher, EntityManagerInterface $em, Security $security, RateLimiterFactory $inscriptionLimiter): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_compte');
        }
        $user = new User();
        $form = $this->createForm(ProfilType::class, $user, ['avec_mot_de_passe' => true])->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$inscriptionLimiter->create($request->getClientIp())->consume()->isAccepted()) {
                throw new TooManyRequestsHttpException(3600);
            }
            $user->setPassword($hasher->hashPassword($user, $form->get('motDePasse')->get('nouveau')->getData()));
            $em->persist($user);
            $em->flush();
            $this->addFlash('success', 'Compte créé. Bienvenue !');

            return $security->login($user, 'form_login', 'main') ?? $this->redirectToRoute('app_accueil');
        }

        return $this->render('securite/inscription.html.twig', ['form' => $form]);
    }

    #[Route('/deconnexion', name: 'app_deconnexion', methods: ['POST'])]
    public function deconnexion(): never
    {
        throw new \LogicException('Géré par le pare-feu.');
    }
}

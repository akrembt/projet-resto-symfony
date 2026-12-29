<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;

/** Pour les boutons (supprimer, annuler, ajouter...) qui n'ont pas de formulaire Symfony. */
trait VerifieCsrf
{
    private function verifierCsrf(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}

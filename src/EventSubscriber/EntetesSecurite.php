<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/** Ajoute à chaque page les en-têtes qui limitent XSS, clickjacking et fuites d'informations. */
#[AsEventListener]
final class EntetesSecurite
{
    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $h = $event->getResponse()->headers;
        // Seuls nos propres fichiers s'exécutent : un script injecté dans la page est bloqué par le navigateur.
        $h->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'same-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($event->getRequest()->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000');
        }
        header_remove('X-Powered-By');
    }
}

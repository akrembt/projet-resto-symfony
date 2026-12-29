<?php

namespace App\Security;

use App\Entity\Commande;
use App\Entity\Reservation;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** Un client n'accède qu'à ses propres commandes et réservations. */
final class ProprietaireVoter extends Voter
{
    public const PROPRIETAIRE = 'PROPRIETAIRE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::PROPRIETAIRE === $attribute && ($subject instanceof Commande || $subject instanceof Reservation);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return null !== $token->getUser() && $subject->getClient() === $token->getUser();
    }
}

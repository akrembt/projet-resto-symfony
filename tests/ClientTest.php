<?php

namespace App\Tests;

use App\Entity\Commande;
use App\Entity\Plat;
use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\StatutCommande;
use App\Enum\StatutReservation;
use PHPUnit\Framework\Attributes\DataProvider;

final class ClientTest extends AppTestCase
{
    public function testInscriptionPuisConnexionAutomatique(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'profil[prenom]' => 'Sana', 'profil[nom]' => 'Zouari', 'profil[email]' => 'sana@test.tn', 'profil[telephone]' => '+216 00 000 000',
            'profil[motDePasse][nouveau][first]' => 'motdepasse2026', 'profil[motDePasse][nouveau][second]' => 'motdepasse2026',
        ]);
        self::assertResponseRedirects();
        $u = $this->trouver(User::class, ['email' => 'sana@test.tn']);
        self::assertNotNull($u);
        self::assertSame(['ROLE_USER'], $u->getRoles());
        self::assertNotSame('motdepasse2026', $u->getPassword());
        $this->client->request('GET', '/compte');
        self::assertResponseIsSuccessful();
    }

    public function testInscriptionRefusee(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'profil[prenom]' => '', 'profil[nom]' => 'X', 'profil[email]' => 'client@test.tn', 'profil[telephone]' => 'abc',
            'profil[motDePasse][nouveau][first]' => 'court', 'profil[motDePasse][nouveau][second]' => 'court',
        ]);
        self::assertResponseStatusCodeSame(422);
        foreach (['Indiquez votre prénom', 'Un compte existe déjà', 'au moins 10 caractères', 'ne contient que des chiffres'] as $message) {
            self::assertAnySelectorTextContains('.invalid-feedback', $message);
        }
    }

    #[DataProvider('criteres')]
    public function testCriteresDeLaCarte(string $query, array $attendus): void
    {
        $page = $this->client->request('GET', '/carte?'.$query);
        self::assertResponseIsSuccessful();
        self::assertSame($attendus, $page->filter('.plat h3')->each(fn ($n) => trim($n->text())));
    }

    public static function criteres(): iterable
    {
        yield 'texte' => ['q=cous', ['Couscous']];
        yield 'végétarien' => ['vegetarien=1', ['Kafteji', 'Salade 100%']];
        yield 'sans piment' => ['sansPiment=1', ['Salade 100%']];
        yield 'prix maximum' => ['prixMax=12', ['Kafteji', 'Salade 100%']];
        yield 'tri' => ['tri=prix_desc', ['Couscous', 'Kafteji', 'Salade 100%']];
        yield 'le % est un caractère ordinaire' => ['q=%25', ['Salade 100%']];
    }

    public function testCommandeComplete(): void
    {
        $this->connecter('client@test.tn');
        $plat = $this->trouver(Plat::class, ['nom' => 'Couscous']);
        $this->client->request('GET', '/carte/'.$plat->getId());
        $this->client->submitForm('Ajouter', ['quantite' => 2]);
        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('.total', '40,000');

        $this->client->request('GET', '/commande');
        $this->client->submitForm('Envoyer la commande', ['commande[mode]' => 'livraison', 'commande[adresseLivraison]' => '']);
        self::assertResponseStatusCodeSame(422);
        $this->client->submitForm('Envoyer la commande', ['commande[mode]' => 'livraison', 'commande[adresseLivraison]' => '1 rue Test']);
        self::assertResponseRedirects();

        $c = $this->trouver(Commande::class);
        self::assertSame(44000, $c->getTotal());
        $this->client->followRedirect();
        $this->client->submitForm('Annuler la commande');
        self::assertSame(StatutCommande::Annulee, $this->trouver(Commande::class)->getStatut());
        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('.vide-message', 'vide');
    }

    public function testReservationPuisCreneauComplet(): void
    {
        $jour = $this->jourOuvert();
        $page = $this->client->request('GET', "/reserver?date=$jour&personnes=4");
        $lien = $page->selectLink('20:00')->link()->getUri();
        $this->client->request('GET', $lien);
        self::assertResponseRedirects('/connexion');

        $this->connecter('client@test.tn');
        $this->client->request('GET', $lien);
        $this->client->submitForm('Réserver', ['note' => 'Anniversaire']);
        self::assertResponseRedirects('/compte/reservations');
        self::assertSame($jour.' 20:00', $this->trouver(Reservation::class)->getDebut()->format('Y-m-d H:i'));

        // La seule table est prise pendant deux heures.
        $page = $this->client->request('GET', "/reserver?date=$jour&personnes=4");
        self::assertCount(0, $page->selectLink('20:00'));
        self::assertCount(0, $page->selectLink('21:30'));
        self::assertCount(1, $page->selectLink('12:00'));

        // Même en envoyant la requête directement.
        $this->client->request('GET', $lien);
        $this->client->submitForm('Réserver');
        self::assertResponseRedirects("/reserver?date=$jour&personnes=4");

        $this->client->request('GET', '/compte/reservations');
        $this->client->submitForm('Annuler');
        self::assertSame(StatutReservation::Annulee, $this->trouver(Reservation::class)->getStatut());
    }

    public function testDateHorsCreneauRefusee(): void
    {
        $this->connecter('client@test.tn');
        foreach (['2020-01-01T20:00', $this->jourOuvert().'T20:07', $this->jourOuvert().'T03:00', 'nimporte'] as $debut) {
            $this->client->request('GET', '/reserver/confirmer?personnes=2&debut='.$debut);
            self::assertResponseRedirects('/reserver');
        }
    }

    public function testChangementDeMotDePasse(): void
    {
        $this->connecter('client@test.tn');
        $this->client->request('GET', '/compte/mot-de-passe');
        $champs = ['mot_de_passe[nouveau][first]' => 'nouveaumdp2026', 'mot_de_passe[nouveau][second]' => 'nouveaumdp2026'];
        $this->client->submitForm('Changer le mot de passe', $champs + ['mot_de_passe[actuel]' => 'faux']);
        self::assertResponseStatusCodeSame(422);
        $this->client->submitForm('Changer le mot de passe', $champs + ['mot_de_passe[actuel]' => 'motdepasse123']);
        self::assertResponseRedirects('/compte');
        $this->client->request('GET', '/compte');
        self::assertResponseIsSuccessful();
    }
}

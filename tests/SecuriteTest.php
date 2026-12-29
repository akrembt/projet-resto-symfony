<?php

namespace App\Tests;

use App\Entity\Commande;
use App\Entity\Plat;
use App\Entity\User;
use App\Enum\StatutCommande;
use PHPUnit\Framework\Attributes\DataProvider;

final class SecuriteTest extends AppTestCase
{
    #[DataProvider('pagesAdmin')]
    public function testAdministrationInterditeAuxClients(string $url): void
    {
        $this->client->request('GET', $url);
        self::assertResponseRedirects('/connexion');
        $this->connecter('client@test.tn');
        $this->client->request('GET', $url);
        self::assertResponseStatusCodeSame(403);
    }

    public static function pagesAdmin(): iterable
    {
        foreach (['', '/plats', '/plats/ajouter', '/categories', '/tables', '/reservations', '/commandes', '/clients'] as $p) {
            yield $p => ['/admin'.$p];
        }
    }

    public function testInjectionSql(): void
    {
        foreach (["' OR '1'='1", "'; DROP TABLE plat; --", "x' UNION SELECT password FROM utilisateur --"] as $attaque) {
            $page = $this->client->request('GET', '/carte?q='.urlencode($attaque));
            self::assertResponseIsSuccessful();
            self::assertCount(0, $page->filter('.plat'));
        }
        self::assertNotNull($this->trouver(Plat::class));

        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => "admin@test.tn' OR '1'='1", '_password' => 'x']);
        $this->client->request('GET', '/compte');
        self::assertResponseRedirects('/connexion');
    }

    public function testXss(): void
    {
        $script = '<script>alert(1)</script>';
        $em = static::getContainer()->get('doctrine')->getManager();
        $plat = $em->getRepository(Plat::class)->findOneBy(['nom' => 'Couscous'])->setNom($script)->setDescription($script);
        $em->flush();
        foreach (['/carte', '/carte/'.$plat->getId(), '/carte?q='.urlencode($script)] as $url) {
            $this->client->request('GET', $url);
            $html = $this->client->getResponse()->getContent();
            self::assertStringNotContainsString($script, $html);
            self::assertStringContainsString('&lt;script&gt;', $html);
        }
        // Deuxième barrière : le navigateur refuse tout script qui ne vient pas du site.
        self::assertStringContainsString("script-src 'self';", $this->client->getResponse()->headers->get('Content-Security-Policy'));
        self::assertResponseHeaderSame('X-Frame-Options', 'DENY');
        self::assertResponseHeaderSame('X-Content-Type-Options', 'nosniff');
    }

    public function testCsrf(): void
    {
        $plat = $this->trouver(Plat::class);
        $this->connecter('client@test.tn');
        $this->client->request('POST', '/panier/ajouter/'.$plat->getId(), ['_token' => 'faux']);
        self::assertResponseStatusCodeSame(403);

        $this->connecter('admin@test.tn');
        $this->client->request('POST', "/admin/plats/{$plat->getId()}/supprimer");
        self::assertResponseStatusCodeSame(403);
        $this->client->request('POST', '/admin/categories/ajouter', ['categorie' => ['nom' => 'Pirate', 'position' => 1]]);
        self::assertResponseStatusCodeSame(422);
        // Une suppression par simple lien est impossible.
        $this->client->request('GET', "/admin/plats/{$plat->getId()}/supprimer");
        self::assertResponseStatusCodeSame(405);
        self::assertNotNull($this->trouver(Plat::class, ['id' => $plat->getId()]));
    }

    public function testCommandeDUnAutreClientInvisible(): void
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        $c = (new Commande())->setClient($this->user('autre@test.tn'))->setTelephone('00 000 000');
        $em->persist($c);
        $em->flush();
        $this->connecter('client@test.tn');
        $this->client->request('GET', '/compte/commandes/'.$c->getReference());
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/compte/commandes/'.$c->getReference().'/annuler');
        self::assertResponseStatusCodeSame(404);
        self::assertSame(StatutCommande::EnAttente, $this->trouver(Commande::class)->getStatut());
    }

    public function testUnClientNePeutPasSeDonnerDesDroits(): void
    {
        $this->client->request('GET', '/inscription');
        $form = $this->client->getCrawler()->selectButton('Créer mon compte')->form([
            'profil[prenom]' => 'P', 'profil[nom]' => 'P', 'profil[email]' => 'pirate@test.tn', 'profil[telephone]' => '00 000 000',
            'profil[motDePasse][nouveau][first]' => 'motdepasse2026', 'profil[motDePasse][nouveau][second]' => 'motdepasse2026',
        ]);
        $valeurs = $form->getPhpValues();
        $valeurs['profil']['roles'] = ['ROLE_ADMIN'];
        $this->client->request('POST', '/inscription', $valeurs);
        self::assertNull($this->trouver(User::class, ['email' => 'pirate@test.tn']));
    }

    public function testBlocageApresCinqEchecs(): void
    {
        for ($i = 0; $i < 6; ++$i) {
            $this->client->request('GET', '/connexion');
            $this->client->submitForm('Se connecter', ['_username' => 'client@test.tn', '_password' => 'faux'.$i]);
        }
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => 'client@test.tn', '_password' => 'motdepasse123']);
        $this->client->followRedirect();
        self::assertSelectorExists('.alert-danger');
    }

    public function testCompteDesactiveDeconnecteEtRefuse(): void
    {
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => 'client@test.tn', '_password' => 'motdepasse123']);
        $this->client->request('GET', '/compte');
        self::assertResponseIsSuccessful();
        $u = $this->user('client@test.tn')->setActif(false);
        static::getContainer()->get('doctrine')->getManager()->flush();
        $this->client->request('GET', '/compte');
        self::assertResponseRedirects('/connexion');
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => 'client@test.tn', '_password' => 'motdepasse123']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alert-danger', 'désactivé');
    }

    public function testAdminIntouchableDepuisLaGestionDesClients(): void
    {
        $this->connecter('admin@test.tn');
        $this->client->request('GET', '/admin/clients/'.$this->user('admin@test.tn')->getId().'/modifier');
        self::assertResponseStatusCodeSame(404);
    }
}

<?php

namespace App\Tests;

use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\Plat;
use App\Entity\Reservation;
use App\Entity\TableResto;
use App\Entity\User;
use App\Enum\StatutCommande;

final class AdminTest extends AppTestCase
{
    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = static::getContainer()->getParameter('dossier_plats');
        $this->connecter('admin@test.tn');
    }

    private function supprimer(string $url, object $e): void
    {
        $page = $this->client->request('GET', $url);
        $this->client->submit($page->filter("form[action='$url/{$e->getId()}/supprimer']")->form());
        self::assertResponseRedirects($url);
    }

    public function testCrudCategorie(): void
    {
        $this->client->request('GET', '/admin/categories/ajouter');
        $this->client->submitForm('Enregistrer', ['categorie[nom]' => 'Desserts', 'categorie[position]' => 3]);
        $c = $this->trouver(Categorie::class, ['nom' => 'Desserts']);
        $this->client->request('GET', "/admin/categories/{$c->getId()}/modifier");
        $this->client->submitForm('Enregistrer', ['categorie[nom]' => 'Douceurs']);
        self::assertNotNull($this->trouver(Categorie::class, ['nom' => 'Douceurs']));
        $this->supprimer('/admin/categories', $c);
        self::assertNull($this->trouver(Categorie::class, ['nom' => 'Douceurs']));
        // Une catégorie qui contient des plats est conservée.
        $this->supprimer('/admin/categories', $this->trouver(Categorie::class, ['nom' => 'Plats']));
        self::assertNotNull($this->trouver(Categorie::class, ['nom' => 'Plats']));
    }

    public function testCrudPlatAvecEnvoiDePhoto(): void
    {
        $cat = $this->trouver(Categorie::class)->getId();
        $photo = \dirname(__DIR__).'/fixtures/images/brik.jpg';
        $form = $this->client->request('GET', '/admin/plats/ajouter')->selectButton('Enregistrer')->form([
            'plat[nom]' => 'Brik', 'plat[categorie]' => $cat, 'plat[description]' => 'Croustillante', 'plat[prix]' => '6,500', 'plat[disponible]' => true,
        ]);
        $form['plat[photo]']->upload($photo);
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/plats');
        $p = $this->trouver(Plat::class, ['nom' => 'Brik']);
        self::assertSame(6500, $p->getPrix());
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}\.jpg$/', $p->getImage());
        self::assertFileExists($this->dossier.'/'.$p->getImage());

        $this->client->request('GET', "/admin/plats/{$p->getId()}/modifier");
        $this->client->submitForm('Enregistrer', ['plat[prix]' => '7,000']);
        self::assertSame(7000, $this->trouver(Plat::class, ['nom' => 'Brik'])->getPrix());
        $this->supprimer('/admin/plats', $p);
        self::assertFileDoesNotExist($this->dossier.'/'.$p->getImage());
    }

    public function testFichierDangereuxRefuse(): void
    {
        $faux = tempnam(sys_get_temp_dir(), 'x').'.jpg';
        file_put_contents($faux, '<?php echo "pirate";');
        $avant = \count(scandir($this->dossier));
        $form = $this->client->request('GET', '/admin/plats/ajouter')->selectButton('Enregistrer')->form([
            'plat[nom]' => 'Pirate', 'plat[categorie]' => $this->trouver(Categorie::class)->getId(), 'plat[description]' => 'x', 'plat[prix]' => '1',
        ]);
        $form['plat[photo]']->upload($faux);
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertCount($avant, scandir($this->dossier));
        unlink($faux);
    }

    public function testCrudTableEtReservation(): void
    {
        $this->client->request('GET', '/admin/tables/ajouter');
        $this->client->submitForm('Enregistrer', ['table_resto[numero]' => 2, 'table_resto[places]' => 2, 'table_resto[emplacement]' => 'patio']);
        $petite = $this->trouver(TableResto::class, ['numero' => 2]);
        self::assertNotNull($petite);

        $champs = ['reservation[client]' => $this->user('client@test.tn')->getId(), 'reservation[debut]' => $this->jourOuvert().'T20:00', 'reservation[personnes]' => 4, 'reservation[table]' => $petite->getId()];
        $this->client->request('GET', '/admin/reservations/ajouter');
        $this->client->submitForm('Enregistrer', $champs);
        self::assertResponseStatusCodeSame(422); // table trop petite
        $champs['reservation[personnes]'] = 2;
        $this->client->submitForm('Enregistrer', $champs);
        self::assertResponseRedirects('/admin/reservations');
        $this->client->request('GET', '/admin/reservations/ajouter');
        $this->client->submitForm('Enregistrer', $champs);
        self::assertResponseStatusCodeSame(422); // table déjà prise

        $r = $this->trouver(Reservation::class);
        $this->client->request('GET', '/admin/reservations?statut=en_attente&jour='.$this->jourOuvert());
        $this->client->submitForm('Confirmer');
        $this->client->request('GET', "/admin/reservations/{$r->getId()}/modifier");
        $this->client->submitForm('Enregistrer', ['reservation[personnes]' => 1]);
        self::assertSame(1, $this->trouver(Reservation::class)->getPersonnes());
        self::assertSame('confirmee', $this->trouver(Reservation::class)->getStatut()->value);

        // Une table avec des réservations ne se supprime pas.
        $this->supprimer('/admin/tables', $petite);
        self::assertNotNull($this->trouver(TableResto::class, ['numero' => 2]));
        $this->supprimer('/admin/reservations', $r);
        $this->supprimer('/admin/tables', $petite);
        self::assertNull($this->trouver(TableResto::class, ['numero' => 2]));
    }

    public function testCrudClient(): void
    {
        $this->client->request('GET', '/admin/clients/ajouter');
        $this->client->submitForm('Enregistrer', [
            'profil[prenom]' => 'Rim', 'profil[nom]' => 'Sassi', 'profil[email]' => 'rim@test.tn', 'profil[telephone]' => '00 000 000', 'profil[actif]' => true,
            'profil[motDePasse][nouveau][first]' => 'motdepasse2026', 'profil[motDePasse][nouveau][second]' => 'motdepasse2026',
        ]);
        self::assertResponseRedirects('/admin/clients');
        $u = $this->user('rim@test.tn');
        $this->client->request('GET', '/admin/clients/'.$u->getId());
        self::assertResponseIsSuccessful();
        $this->client->request('GET', "/admin/clients/{$u->getId()}/modifier");
        $this->client->submitForm('Enregistrer', ['profil[actif]' => false]);
        self::assertFalse($this->user('rim@test.tn')->isActif());
        $this->supprimer('/admin/clients', $u);
        self::assertNull($this->trouver(User::class, ['email' => 'rim@test.tn']));
    }

    public function testSuiviCommandeEtStatistiques(): void
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        $c = (new Commande())->setClient($this->user('client@test.tn'))->setTelephone('00 000 000');
        $c->ajouterLigne($em->getRepository(Plat::class)->findOneBy(['nom' => 'Couscous']), 3);
        $c->calculerTotal();
        $em->persist($c);
        $em->flush();

        $url = '/admin/commandes/'.$c->getId();
        $this->client->request('GET', $url);
        $this->client->submitForm('Lancer la préparation');
        self::assertSame(StatutCommande::EnPreparation, $this->trouver(Commande::class)->getStatut());
        // Retour en arrière interdit.
        $jeton = $this->client->request('GET', $url)->filter('input[name=_token]')->first()->attr('value');
        $this->client->request('POST', $url.'/statut', ['_token' => $jeton, 'statut' => 'en_attente']);
        self::assertSame(StatutCommande::EnPreparation, $this->trouver(Commande::class)->getStatut());

        foreach ([7, 30, 90] as $p) {
            $this->client->request('GET', '/admin?periode='.$p);
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('.chiffres', '60,000');
        }
        foreach (['/admin/commandes', '/admin/commandes?q=client&statut=en_preparation', '/admin/plats?q=cous&page=99', '/admin/clients?q=test'] as $page) {
            $this->client->request('GET', $page);
            self::assertResponseIsSuccessful();
        }
    }
}

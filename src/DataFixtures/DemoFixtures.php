<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\Plat;
use App\Entity\Reservation;
use App\Entity\TableResto;
use App\Entity\User;
use App\Enum\Emplacement;
use App\Enum\ModeCommande;
use App\Enum\StatutCommande;
use App\Enum\StatutReservation;
use App\Service\Horaires;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Données fictives pour la démonstration. */
final class DemoFixtures extends Fixture
{
    private const CARTE = [
        ['Entrées', 'Pour commencer ou à partager.', [
            ['Salade méchouia', 'Poivrons, tomates et ail grillés à la braise, puis hachés. Thon, œuf dur et olives.', 9500, 'mechouia', false, true, true],
            ['Brik à l\'œuf', 'Feuille de malsouka croustillante, œuf coulant, thon, persil et câpres. Citron à presser.', 6000, 'brik', false, false, true],
            ['Chorba frik', 'Soupe de blé vert concassé, tomate, céleri et coriandre.', 8000, 'chorba', true, false, false],
        ]],
        ['Plats', 'Servis avec du pain tabouna.', [
            ['Couscous à l\'agneau', 'Semoule roulée fine, épaule d\'agneau, carottes, courgettes et pois chiches.', 24000, 'couscous', false, true, true],
            ['Ojja merguez', 'Œufs cuits dans une sauce tomate à l\'ail et à la harissa, avec merguez.', 17500, 'ojja', false, true, false],
            ['Kafteji', 'Courge, pommes de terre, poivrons et tomates frits, hachés avec des œufs.', 13000, 'kafteji', true, true, false],
        ]],
        ['Grillades', 'Cuites à la braise d\'olivier.', [
            ['Loup grillé', 'Loup entier au cumin et au citron, légumes grillés.', 32000, 'loup', false, false, true],
            ['Brochettes d\'agneau', 'Trois brochettes marinées au romarin, oignons et poivrons.', 26000, 'brochettes', false, false, true],
        ]],
        ['Desserts', 'Faits maison.', [
            ['Makroudh', 'Losanges de semoule fourrés aux dattes et trempés dans le miel. Six pièces.', 7000, 'makroudh', true, false, true],
            ['Baklawa', 'Feuilles fines, amandes, pistaches et eau de fleur de géranium.', 8500, 'baklawa', true, false, false],
        ]],
        ['Boissons', 'Fraîches ou brûlantes.', [
            ['Thé à la menthe et pignons', 'Thé vert infusé à la menthe fraîche, pignons de pin.', 4500, 'the', true, false, false],
            ['Citronnade', 'Citrons entiers mixés, eau de fleur d\'oranger.', 5000, 'citronnade', true, false, false],
        ]],
    ];

    public function __construct(
        private UserPasswordHasherInterface $hasher,
        private string $dossierPlats,
        #[Autowire('%kernel.project_dir%/fixtures/images')] private string $images,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        mt_srand(2026); // Toujours les mêmes données.
        $fs = new Filesystem();

        $manager->persist($this->utilisateur('admin@resto.test', 'Admin2026resto', 'Nour', 'Admin')->setRoles(['ROLE_ADMIN']));
        $clients = [$this->utilisateur('client@resto.test', 'Client2026resto', 'Amine', 'Trabelsi')->setAdresse('8 rue du Lac, Tunis')];
        foreach ([['Salma', 'Ben Ali'], ['Yassine', 'Gharbi'], ['Ines', 'Jaziri'], ['Karim', 'Mansour'], ['Leïla', 'Ayari'], ['Omar', 'Chebbi']] as $i => [$p, $n]) {
            $clients[] = $this->utilisateur('client'.($i + 2).'@resto.test', 'Client2026resto', $p, $n);
        }
        foreach ($clients as $c) {
            $c->setCreeLe(new \DateTimeImmutable('-'.mt_rand(91, 200).' days'));
            $manager->persist($c);
        }

        $plats = [];
        foreach (self::CARTE as $position => [$nom, $description, $liste]) {
            $categorie = (new Categorie())->setNom($nom)->setDescription($description)->setPosition($position + 1);
            $manager->persist($categorie);
            foreach ($liste as [$nomPlat, $texte, $prix, $image, $vege, $epice, $avant]) {
                $fichier = 'demo-'.$image.'.jpg';
                $fs->copy($this->images.'/'.$image.'.jpg', $this->dossierPlats.'/'.$fichier, true);
                $plats[] = $plat = (new Plat())->setNom($nomPlat)->setDescription($texte)->setPrix($prix)->setImage($fichier)
                    ->setVegetarien($vege)->setEpice($epice)->setMisEnAvant($avant)->setCategorie($categorie);
                $manager->persist($plat);
            }
        }

        $tables = [];
        foreach ([[2, 'Salle'], [2, 'Salle'], [4, 'Salle'], [4, 'Salle'], [4, 'Terrasse'], [2, 'Terrasse'], [6, 'Patio'], [8, 'Patio']] as $i => [$places, $lieu]) {
            $tables[] = $t = (new TableResto())->setNumero($i + 1)->setPlaces($places)->setEmplacement(Emplacement::from(strtolower($lieu)));
            $manager->persist($t);
        }

        $maintenant = new \DateTimeImmutable();
        for ($j = 89; $j >= 0; --$j) {
            $jour = new \DateTimeImmutable("today -$j days");
            if (!Horaires::estOuvert($jour) && $j > 0) {
                continue;
            }
            $n = 0 === $j ? 3 : mt_rand(2, 5) + ($jour->format('N') >= 5 ? 3 : 0);
            for ($k = 0; $k < $n; ++$k) {
                $date = 0 === $j ? $maintenant->modify('-'.(10 + 25 * $k).' minutes') : $jour->setTime(mt_rand(0, 1) ? mt_rand(12, 13) : mt_rand(19, 21), mt_rand(0, 59));
                $c = (new Commande())->setClient($client = $clients[mt_rand(0, 6)])->setTelephone($client->getTelephone())->setCreeLe($date);
                if (mt_rand(0, 2)) {
                    $c->setMode(ModeCommande::Livraison)->setAdresseLivraison($client->getAdresse() ?? mt_rand(1, 60).' avenue de Carthage, Tunis')->setFraisLivraison(4000);
                }
                $choix = (array) array_rand($plats, mt_rand(2, 4));
                foreach ($choix as $i) {
                    $c->ajouterLigne($plats[$i], mt_rand(1, 3));
                }
                $c->calculerTotal();
                $c->setStatut(0 === $j ? [StatutCommande::EnAttente, StatutCommande::EnPreparation, StatutCommande::Prete][$k] : (mt_rand(1, 14) > 1 ? StatutCommande::Terminee : StatutCommande::Annulee));
                $manager->persist($c);
            }
        }

        for ($j = -89; $j <= 10; ++$j) {
            $jour = new \DateTimeImmutable("today $j days");
            if (!Horaires::estOuvert($jour)) {
                continue;
            }
            shuffle($tables);
            foreach (\array_slice($tables, 0, $j > 0 ? 2 : mt_rand(2, 5)) as $i => $t) {
                $debut = $jour->setTime($i % 2 ? 20 : 12, 30);
                $statut = $debut < $maintenant
                    ? (mt_rand(1, 10) > 1 ? StatutReservation::Honoree : StatutReservation::Annulee)
                    : ($i % 2 ? StatutReservation::Confirmee : StatutReservation::EnAttente);
                $manager->persist((new Reservation())->setClient($clients[mt_rand(0, 6)])->setTable($t)->setDebut($debut)
                    ->setPersonnes(max(1, $t->getPlaces() - mt_rand(0, 1)))->setStatut($statut)->setCreeLe(min($maintenant, $debut->modify('-2 days'))));
            }
        }
        $manager->flush();
    }

    private function utilisateur(string $email, string $mdp, string $prenom, string $nom): User
    {
        $u = (new User())->setEmail($email)->setPrenom($prenom)->setNom($nom)->setTelephone('+216 00 000 '.mt_rand(100, 999));

        return $u->setPassword($this->hasher->hashPassword($u, $mdp));
    }
}

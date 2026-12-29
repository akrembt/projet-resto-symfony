<?php

namespace App\Tests;

use App\Entity\Categorie;
use App\Entity\Plat;
use App\Entity\TableResto;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Chaque test part d'une base neuve avec quelques données. */
abstract class AppTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        static::getContainer()->get('cache.rate_limiter')->clear();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $outil = new SchemaTool($this->em);
        $meta = $this->em->getMetadataFactory()->getAllMetadata();
        $this->em->getConnection()->executeStatement('PRAGMA foreign_keys = OFF');
        $outil->dropDatabase();
        $outil->createSchema($meta);
        $this->em->getConnection()->executeStatement('PRAGMA foreign_keys = ON');

        $this->creerUser('admin@test.tn', ['ROLE_ADMIN']);
        $this->creerUser('client@test.tn');
        $this->creerUser('autre@test.tn');
        $cat = (new Categorie())->setNom('Plats');
        $this->em->persist($cat);
        foreach ([['Couscous', 20000, false, true], ['Kafteji', 12000, true, true], ['Salade 100%', 8000, true, false]] as [$nom, $prix, $vege, $epice]) {
            $this->em->persist((new Plat())->setNom($nom)->setDescription('Description')->setPrix($prix)->setVegetarien($vege)->setEpice($epice)->setCategorie($cat));
        }
        $this->em->persist((new TableResto())->setNumero(1)->setPlaces(4));
        $this->em->flush();
    }

    protected function creerUser(string $email, array $roles = []): User
    {
        $u = (new User())->setEmail($email)->setPrenom('Test')->setNom(ucfirst(strtok($email, '@')))->setTelephone('00 000 000')->setRoles($roles);
        $u->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($u, 'motdepasse123'));
        $this->em->persist($u);

        return $u;
    }

    protected function connecter(string $email): void
    {
        $this->client->loginUser($this->user($email));
    }

    protected function user(string $email): User
    {
        return $this->trouver(User::class, ['email' => $email]);
    }

    protected function trouver(string $classe, array $criteres = []): ?object
    {
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();

        return $em->getRepository($classe)->findOneBy($criteres);
    }

    /** Prochain jour d'ouverture, à partir de demain. */
    protected function jourOuvert(): string
    {
        $d = new \DateTimeImmutable('tomorrow');

        return ('1' === $d->format('N') ? $d->modify('+1 day') : $d)->format('Y-m-d');
    }
}

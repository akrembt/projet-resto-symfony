<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand('app:creer-admin', 'Crée un compte administrateur')]
final class CreerAdminCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher, private ValidatorInterface $validator)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $user = (new User())
            ->setEmail(mb_strtolower(trim((string) $io->ask('Adresse e-mail'))))
            ->setPrenom($io->ask('Prénom'))
            ->setNom($io->ask('Nom'))
            ->setTelephone($io->ask('Téléphone'))
            ->setRoles(['ROLE_ADMIN']);
        $mdp = (string) $io->askHidden('Mot de passe (10 caractères minimum)');

        $erreurs = $this->validator->validate($user);
        if (\count($erreurs) || mb_strlen($mdp) < 10) {
            foreach ($erreurs as $e) {
                $io->error((string) $e->getMessage());
            }
            if (mb_strlen($mdp) < 10) {
                $io->error('Le mot de passe est trop court.');
            }

            return Command::FAILURE;
        }
        $user->setPassword($this->hasher->hashPassword($user, $mdp));
        $this->em->persist($user);
        $this->em->flush();
        $io->success('Administrateur créé.');

        return Command::SUCCESS;
    }
}

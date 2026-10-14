<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Créer un compte administrateur ShopFlow',
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);
        $helper = $this->getHelper('question');

        // Demander l'adresse e-mail
        $emailQuestion = new Question('Adresse e-mail de l’administrateur : ');
        $emailQuestion->setValidator(function ($answer) {
            if (!is_string($answer) || !filter_var($answer, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Veuillez saisir une adresse e-mail valide.');
            }

            return strtolower(trim($answer));
        });

        $email = $helper->ask($input, $output, $emailQuestion);

        // Vérifier que cet e-mail n'existe pas déjà
        $existingUser = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        if ($existingUser) {
            $io->error('Un utilisateur avec cet e-mail existe déjà.');

            return Command::FAILURE;
        }

        // Demander le mot de passe sans l'afficher dans le terminal
        $passwordQuestion = new Question('Mot de passe administrateur : ');
        $passwordQuestion->setHidden(true);
        $passwordQuestion->setHiddenFallback(false);
        $passwordQuestion->setValidator(function ($answer) {
            if (!is_string($answer) || trim($answer) === '' || strlen($answer) < 8) {
                throw new \RuntimeException(
                    'Le mot de passe doit contenir au moins 8 caractères et ne pas être vide.'
                );
            }

            return $answer;
        });

        $plainPassword = $helper->ask($input, $output, $passwordQuestion);

        // Créer l'utilisateur et lui attribuer le rôle administrateur
        $admin = new User();
        $admin->setEmail($email);
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, $plainPassword)
        );

        // Enregistrer le compte dans la base de données
        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $io->success('Compte administrateur créé avec succès.');

        return Command::SUCCESS;
    }
}

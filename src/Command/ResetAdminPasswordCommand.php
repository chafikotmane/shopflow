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
    name: 'app:reset-admin-password',
    description: 'Réinitialiser le mot de passe administrateur',
)]
class ResetAdminPasswordCommand extends Command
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

        // Rechercher le compte administrateur existant
        $admin = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => 'ckoe96@gmail.com']);

        if (!$admin || !in_array('ROLE_ADMIN', $admin->getRoles(), true)) {
            $io->error('Compte administrateur introuvable.');

            return Command::FAILURE;
        }

        // Demander un nouveau mot de passe masqué
        $question = new Question('Nouveau mot de passe : ');
        $question->setHidden(true);
        $question->setHiddenFallback(false);
        $question->setValidator(function ($answer) {
            if (!is_string($answer) || trim($answer) === '' || strlen($answer) < 8) {
                throw new \RuntimeException(
                    'Le mot de passe doit contenir au moins 8 caractères.'
                );
            }

            return $answer;
        });

        $plainPassword = $helper->ask($input, $output, $question);

        // Chiffrer le nouveau mot de passe
        $admin->setPassword(
            $this->passwordHasher->hashPassword($admin, $plainPassword)
        );

        // Enregistrer le nouveau hash
        $this->entityManager->flush();

        $io->success('Mot de passe administrateur réinitialisé.');

        return Command::SUCCESS;
    }
}

<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrfTokenManager
    ): Response {
        // Créer un nouvel utilisateur
        $user = new User();

        // Vérifier si le formulaire a été envoyé
        if ($request->isMethod('POST')) {

            // Vérifier le jeton CSRF envoyé par le formulaire
            $token = new CsrfToken(
                'register',
                $request->request->get('_token')
            );

            if (!$csrfTokenManager->isTokenValid($token)) {
                throw $this->createAccessDeniedException(
                    'Jeton CSRF invalide.'
                );
            }

            // Récupérer les données du formulaire
            $email = $request->request->get('email');
            $password = $request->request->get('password');

            // Vérifier que les champs sont remplis
            if (empty($email) || empty($password)) {
                $this->addFlash('error', 'Tous les champs sont obligatoires.');
                return $this->redirectToRoute('app_register');
            }

            // Vérifier si l'email existe déjà
            $existingUser = $entityManager
                ->getRepository(User::class)
                ->findOneBy(['email' => $email]);

            if ($existingUser) {
                $this->addFlash('error', 'Cet email est déjà utilisé.');
                return $this->redirectToRoute('app_register');
            }

            // Définir l'email du nouvel utilisateur
            $user->setEmail($email);

            // Attribuer uniquement le rôle client
            $user->setRoles(['ROLE_USER']);

            // Hacher le mot de passe avant de le stocker
            $hashedPassword = $passwordHasher->hashPassword(
                $user,
                $password
            );

            $user->setPassword($hashedPassword);

            // Enregistrer l'utilisateur dans la base de données
            $entityManager->persist($user);
            $entityManager->flush();

            // Confirmer l'inscription
            $this->addFlash('success', 'Compte créé avec succès. Vous pouvez vous connecter.');

            // Rediriger vers la connexion
            return $this->redirectToRoute('app_login');
        }

        // Afficher le formulaire d'inscription
        return $this->render('registration/index.html.twig');
    }
}

# ShopFlow — Fashion E-commerce

**ShopFlow** est une application web e-commerce spécialisée dans la vente de vêtements, développée avec **PHP, Symfony, Twig et MySQL**.

Ce projet a été réalisé dans un objectif d'apprentissage et de mise en pratique du développement web backend avec Symfony, tout en proposant une interface utilisateur moderne et responsive.

 **[Voir la démonstration](https://shopflow-qqlp.onrender.com)**  
 **[Consulter le code source](https://github.com/chafikotmane/shopflow)**

---

##  Présentation

ShopFlow propose une expérience de boutique en ligne permettant aux visiteurs de consulter les produits, rechercher des articles, filtrer le catalogue et préparer leurs achats.

Les utilisateurs authentifiés peuvent accéder aux fonctionnalités liées aux commandes, tandis que les administrateurs disposent d'un espace de gestion.

L'application suit une architecture basée sur Symfony, Doctrine ORM et le moteur de templates Twig.

##  Fonctionnalités

###  Espace utilisateur

- Consultation du catalogue de vêtements.
- Consultation des détails des produits.
- Recherche, filtrage et tri des articles.
- Pagination du catalogue : 8 produits par page.
- Inscription, connexion et déconnexion.
- Gestion du panier et des quantités.
- Validation de commande.
- Simulation du paiement.
- Consultation de l'historique des commandes.

###  Espace administrateur

- Accès protégé par le rôle `ROLE_ADMIN`.
- Tableau de bord d'administration.
- Gestion des produits (CRUD).
- Gestion des catégories.
- Consultation et gestion des commandes.

###  Interface

- Design responsive basé sur Bootstrap 5.
- Templates Twig réutilisables.
- Identité visuelle blanc, anthracite, beige et doré.
- Navigation adaptée aux écrans mobiles.
- Catalogue avec bannière, filtres et cartes produits.
- Messages de notification Symfony.

##  Stack technique

| Technologie | Utilisation |
|---|---|
| PHP 8.2 | Langage backend |
| Symfony 7.4 | Framework web |
| Twig | Templates HTML |
| Doctrine ORM | Accès aux données |
| MySQL / MariaDB | Base de données relationnelle |
| Bootstrap 5 | Interface responsive |
| HTML5 / CSS3 / JavaScript | Frontend |
| Composer | Gestion des dépendances |
| Git / GitHub | Versionnement |
| Docker | Conteneurisation |
| Render | Hébergement de l'application |
| Aiven MySQL | Base de données de production |

##  Architecture

Le projet utilise les composants classiques d'une application Symfony.

```text
shopflow/
├── config/             # Configuration Symfony
├── migrations/         # Migrations de la base de données
├── public/             # Point d'entrée et fichiers publics
│   └── images/         # Images de la boutique
├── src/
│   ├── Controller/     # Routes et logique des requêtes
│   ├── Entity/         # Modèles de données Doctrine
│   ├── Repository/     # Requêtes vers la base de données
│   └── Form/           # Formulaires Symfony
├── templates/          # Vues Twig
├── tests/              # Tests, si présents
├── .env                # Configuration par défaut
├── composer.json       # Dépendances PHP
└── README.md
```

### Fonctionnement général

1. Le navigateur envoie une requête HTTP.
2. Symfony associe l'URL à une route.
3. Un contrôleur traite la requête.
4. Doctrine ORM interagit avec la base de données.
5. Twig génère le contenu HTML.
6. Le navigateur affiche la réponse.

##  Installation locale

### Prérequis

- PHP compatible avec les contraintes du projet.
- Composer.
- MySQL ou MariaDB.
- Git.
- Extensions PHP requises par Symfony et Doctrine.

### 1. Cloner le projet

```bash
git clone https://github.com/chafikotmane/shopflow.git
cd shopflow
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configurer la base de données

Créer un fichier `.env.local` avec les paramètres de la base locale :

```dotenv
APP_ENV=dev
DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@127.0.0.1:3306/shopflow?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
```

Adapter les identifiants et la version de MariaDB à l'environnement utilisé.

**Ne jamais publier les identifiants réels dans GitHub.**

### 4. Créer la base de données

```bash
php bin/console doctrine:database:create
```

### 5. Exécuter les migrations

```bash
php bin/console doctrine:migrations:migrate
```

### 6. Démarrer l'application

Avec le serveur PHP intégré :

```bash
php -S 127.0.0.1:8000 -t public
```

Accéder ensuite à :

`http://127.0.0.1:8000`

> Les données de démonstration et le compte administrateur nécessitent une initialisation adaptée à la configuration du projet.

##  Sécurité

- Authentification des utilisateurs avec Symfony Security.
- Contrôle d'accès par rôles.
- Protection des fonctionnalités administrateur.
- Configuration sensible conservée dans les variables d'environnement.
- Séparation des configurations de développement et de production.

##  Déploiement

L'application est hébergée sur **Render** avec une configuration Docker et utilise **Aiven MySQL** pour la persistance des données.

Le processus de publication repose sur :

1. Développement et vérification en local.
2. Création d'un commit Git.
3. Publication sur GitHub.
4. Déploiement de la nouvelle version sur Render.
5. Configuration des variables d'environnement de production.
6. Application des migrations Doctrine si nécessaire.
7. Vérification du fonctionnement en ligne.
##  Captures d'écran

###  Page d'accueil
![Page d'accueil ShopFlow](screenshots/page%20d'accueil.png)

###  Catalogue et filtres
![Catalogue ShopFlow](screenshots/catalogue.png)

###  Détails d'un produit
![Détails produit ShopFlow](screenshots/Détails%20produit.png)

###  Panier
![Panier ShopFlow](screenshots/Panier.png)

###  Historique des commandes
![Historique des commandes ShopFlow](screenshots/commandes.png)

###  Tableau de bord administrateur
![Administration ShopFlow](screenshots/administration.png)

## 🚀 Améliorations envisagées

- Intégration d'un paiement réel via un prestataire sécurisé.
- Gestion avancée du stock.
- Ajout de tests automatisés.
- Confirmation des commandes par e-mail.
- Liste de favoris.
- Avis et évaluations des produits.
- Amélioration du référencement et de l'accessibilité.
- Pipeline CI/CD avec tests automatiques.

## 🎯 Objectifs pédagogiques

Ce projet m'a permis de découvrir et de pratiquer :

- L'architecture MVC avec Symfony.
- La programmation orientée objet en PHP.
- La création d'entités et de relations avec Doctrine.
- Les migrations de bases de données.
- Les formulaires et les validations.
- L'authentification et la gestion des autorisations.
- La gestion des sessions et des commandes.
- Le développement d'interfaces avec Twig et Bootstrap.
- La gestion des versions avec Git et GitHub.
- Le déploiement d'une application conteneurisée.

## 👨‍💻 Auteur

**Otmane Chafik**

Développeur web Full Stack, avec un intérêt particulier pour les applications web, les architectures backend et les technologies modernes.

[GitHub](https://github.com/chafikotmane) · [LinkedIn](https://www.linkedin.com/in/otmane-chafik-21620a215/)

---


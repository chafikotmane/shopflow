<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:shopflow:seed-demo',
    description: 'Ajoute les catégories et les produits de démonstration ShopFlow.'
)]
class ShopflowSeedDemoCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CategoryRepository $categoryRepository,
        private ProductRepository $productRepository,
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        // Catégories et descriptions de démonstration.
        $categoryData = [
            'Autres' =>
                'Accessoires pratiques pour compléter le quotidien.',
            'Bijoux & Montres' =>
                'Colliers, bracelets, bagues et montres pour toutes les occasions.',
            'Casquettes & Chapeaux' =>
                'Casquettes urbaines et chapeaux élégants pour les journées ensoleillées.',
            'Espadrilles & Sneakers' =>
                'Chaussures décontractées alliant style et confort.',
            'Lunettes de soleil' =>
                'Montures modernes et intemporelles pour compléter votre look.',
            'Pantalons & Jeans' =>
                'Jeans et pantalons adaptés aux tenues quotidiennes.',
            'Parfumerie & Fragrances' =>
                'Fragrances de démonstration aux notes variées.',
            'T-shirts' =>
                'T-shirts essentiels aux coupes et couleurs variées.',
            'Tricots & Pulls' =>
                'Pulls et gilets en maille pour les journées fraîches.',
        ];

        $categories = [];
        $categoriesCreated = 0;

        foreach ($categoryData as $name => $description) {
            $category = $this->categoryRepository->findOneBy([
                'name' => $name,
            ]);

            if (!$category) {
                $category = (new Category())
                    ->setName($name)
                    ->setDescription($description);

                $this->entityManager->persist($category);
                $categoriesCreated++;
            }

            $categories[$name] = $category;
        }

        // Enregistrer les catégories pour obtenir leurs identifiants.
        $this->entityManager->flush();

        // Chaque produit contient : nom, description, prix, stock, catégorie.
        $products = [
            [
                'Portefeuille en cuir classique',
                'Portefeuille compact avec plusieurs compartiments pour cartes et billets.',
                '149.00',
                25,
                'Autres',
            ],
            [
                'Gourde isotherme',
                'Gourde en acier inoxydable pour le bureau, le sport et les déplacements.',
                '119.00',
                30,
                'Autres',
            ],
            [
                'Sac tote bag en toile',
                'Sac léger et réutilisable pour les courses et les sorties.',
                '69.00',
                40,
                'Autres',
            ],

            [
                'Collier doré minimaliste',
                'Collier à chaîne fine pour une tenue quotidienne ou habillée.',
                '129.00',
                20,
                'Bijoux & Montres',
            ],
            [
                'Montre Classic Silver',
                'Montre au bracelet métallique argenté et au cadran épuré.',
                '299.00',
                12,
                'Bijoux & Montres',
            ],
            [
                'Boucles d’oreilles créoles',
                'Créoles dorées au design sobre et intemporel.',
                '89.00',
                35,
                'Bijoux & Montres',
            ],

            [
                'Casquette Urban Black',
                'Casquette noire à visière courbée et fermeture réglable.',
                '99.00',
                25,
                'Casquettes & Chapeaux',
            ],
            [
                'Chapeau d’été beige',
                'Chapeau léger à larges bords pour les journées ensoleillées.',
                '119.00',
                18,
                'Casquettes & Chapeaux',
            ],
            [
                'Casquette Sport Navy',
                'Casquette bleu marine au style sportif et dynamique.',
                '79.00',
                32,
                'Casquettes & Chapeaux',
            ],

            [
                'Sneakers Urban White',
                'Baskets blanches au design épuré pour les tenues décontractées.',
                '349.00',
                15,
                'Espadrilles & Sneakers',
            ],
            [
                'Sneakers Active Black',
                'Chaussures noires au style sportif et à la semelle souple.',
                '399.00',
                12,
                'Espadrilles & Sneakers',
            ],
            [
                'Espadrilles Summer Beige',
                'Chaussures estivales en toile beige avec semelle d’inspiration naturelle.',
                '179.00',
                20,
                'Espadrilles & Sneakers',
            ],

            [
                'Lunettes Classic Black',
                'Lunettes à monture noire au style intemporel.',
                '149.00',
                24,
                'Lunettes de soleil',
            ],
            [
                'Lunettes Aviator Gold',
                'Monture métallique dorée et silhouette aviateur.',
                '179.00',
                16,
                'Lunettes de soleil',
            ],
            [
                'Lunettes Retro Brown',
                'Monture écaille marron au style rétro.',
                '159.00',
                18,
                'Lunettes de soleil',
            ],

            [
                'Jean Classic Blue',
                'Jean bleu à coupe droite pour les sorties et les journées décontractées.',
                '279.00',
                20,
                'Pantalons & Jeans',
            ],
            [
                'Jean Slim Black',
                'Jean noir à coupe ajustée, facile à associer.',
                '299.00',
                14,
                'Pantalons & Jeans',
            ],
            [
                'Pantalon Chino Beige',
                'Pantalon beige adapté aux tenues de bureau et aux sorties.',
                '249.00',
                17,
                'Pantalons & Jeans',
            ],

            [
                'Amber Night - 50 ml',
                'Parfum fictif de démonstration aux notes ambrées et boisées.',
                '249.00',
                10,
                'Parfumerie & Fragrances',
            ],
            [
                'Citrus Fresh - 50 ml',
                'Fragrance fictive de démonstration au profil frais et citronné.',
                '199.00',
                15,
                'Parfumerie & Fragrances',
            ],
            [
                'Rose Élégance - 50 ml',
                'Fragrance fictive de démonstration au profil floral.',
                '229.00',
                12,
                'Parfumerie & Fragrances',
            ],

            [
                'T-shirt Essential White',
                'T-shirt blanc à col rond et coupe classique.',
                '89.00',
                35,
                'T-shirts',
            ],
            [
                'T-shirt Oversize Black',
                'T-shirt noir ample au style urbain.',
                '119.00',
                28,
                'T-shirts',
            ],
            [
                'T-shirt Essential Sage',
                'T-shirt vert sauge au design minimaliste.',
                '99.00',
                22,
                'T-shirts',
            ],

            [
                'Pull Knit Beige',
                'Pull beige en maille à col rond pour les journées fraîches.',
                '229.00',
                16,
                'Tricots & Pulls',
            ],
            [
                'Pull Classic Navy',
                'Pull bleu marine à coupe classique.',
                '249.00',
                13,
                'Tricots & Pulls',
            ],
            [
                'Gilet Soft Grey',
                'Gilet gris en maille avec fermeture boutonnée.',
                '269.00',
                11,
                'Tricots & Pulls',
            ],
        ];

        $productsCreated = 0;
        $productsSkipped = 0;

        foreach ($products as [$name, $description, $price, $stock, $categoryName]) {
            // Ne pas recréer un produit portant déjà ce nom.
            $existingProduct = $this->productRepository->findOneBy([
                'name' => $name,
            ]);

            if ($existingProduct) {
                $productsSkipped++;
                continue;
            }

            $product = (new Product())
                ->setName($name)
                ->setDescription($description)
                ->setPrice($price)
                ->setStock($stock)
                ->setImage(null)
                ->setCategory($categories[$categoryName]);

            $this->entityManager->persist($product);
            $productsCreated++;
        }

        $this->entityManager->flush();

        $io->success('Import de démonstration terminé !');
        $io->table(
            ['Résultat', 'Nombre'],
            [
                ['Catégories créées', $categoriesCreated],
                ['Produits créés', $productsCreated],
                ['Produits ignorés (déjà existants)', $productsSkipped],
            ]
        );

        $io->note(
            'Les produits sont ajoutés sans image. Les prix sont des données fictives en MAD.'
        );

        return Command::SUCCESS;
    }
}

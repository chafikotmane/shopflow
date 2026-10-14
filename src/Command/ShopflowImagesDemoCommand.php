<?php

namespace App\Command;

use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:shopflow:images-demo',
    description: 'Ajoute des images de démonstration aux produits ShopFlow.'
)]
class ShopflowImagesDemoCommand extends Command
{
    public function __construct(
        private ProductRepository $productRepository,
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        // Une photo de démonstration par catégorie.
        $images = [
            'Autres' =>
                'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=800&q=80',

            'Bijoux & Montres' =>
                'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80',

            'Casquettes & Chapeaux' =>
                'https://images.unsplash.com/photo-帽?auto=format&fit=crop&w=800&q=80',

            'Espadrilles & Sneakers' =>
                'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=800&q=80',

            'Lunettes de soleil' =>
                'https://images.unsplash.com/photo-1511499767150-a48a237f0083?auto=format&fit=crop&w=800&q=80',

            'Pantalons & Jeans' =>
                'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=800&q=80',

            'Parfumerie & Fragrances' =>
                'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=800&q=80',

            'T-shirts' =>
                'https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=800&q=80',

            'Tricots & Pulls' =>
                'https://images.unsplash.com/photo-1576566588028-4147f3842f27?auto=format&fit=crop&w=800&q=80',
        ];

        $updated = 0;
        $withoutCategory = 0;

        foreach ($this->productRepository->findAll() as $product) {
            $category = $product->getCategory();

            if (!$category) {
                $withoutCategory++;
                continue;
            }

            $categoryName = $category->getName();

            if (!isset($images[$categoryName])) {
                continue;
            }

            // Enregistre l'URL de la photo dans la propriété image.
            $product->setImage($images[$categoryName]);
            $updated++;
        }

        $this->entityManager->flush();

        $io->success(sprintf(
            '%d produit(s) mis à jour avec une image.',
            $updated
        ));

        if ($withoutCategory > 0) {
            $io->warning(sprintf(
                '%d produit(s) sans catégorie ont été ignorés.',
                $withoutCategory
            ));
        }

        $io->note(
            'Les photos sont distantes : une connexion Internet est nécessaire pour les afficher.'
        );

        return Command::SUCCESS;
    }
}

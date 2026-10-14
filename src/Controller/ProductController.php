<?php

namespace App\Controller;
use Symfony\Component\HttpKernel\Attribute\MapEntity;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Category;
use App\Repository\CategoryRepository;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\KernelInterface;
class ProductController extends AbstractController
{



    #[Route('/products', name: 'app_products', methods: ['GET'])]
    public function index(
        Request $request,
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $search = trim((string) $request->query->get('search', ''));

        $minPriceInput = $request->query->get('minPrice', '');
        $maxPriceInput = $request->query->get('maxPrice', '');

        $minPrice = is_numeric($minPriceInput)
            && (float) $minPriceInput >= 0
            ? (float) $minPriceInput
            : null;

        $maxPrice = is_numeric($maxPriceInput)
            && (float) $maxPriceInput >= 0
            ? (float) $maxPriceInput
            : null;

        if (
            $minPrice !== null
            && $maxPrice !== null
            && $minPrice > $maxPrice
        ) {
            $minPrice = null;
            $maxPrice = null;
        }

        $allowedSorts = [
            'name_asc',
            'name_desc',
            'price_asc',
            'price_desc',
        ];

        $sort = (string) $request->query->get('sort', 'name_asc');

        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'name_asc';
        }

        $categoryInput = $request->query->get('category');
        $categoryId = filter_var(
            $categoryInput,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($categoryId === false || $categoryId === null) {
            $categoryId = null;
        } elseif (!$categoryRepository->find($categoryId)) {
            $categoryId = null;
        }

        $pageInput = $request->query->get('page', 1);
        $page = filter_var($pageInput, FILTER_VALIDATE_INT);

        if ($page === false || $page === null || $page < 1) {
            $page = 1;
        }

        $limit = 6;

        $result = $productRepository->findCatalog(
            $search,
            $minPrice,
            $maxPrice,
            $categoryId,
            $sort,
            $page,
            $limit
        );

        $total = $result['total'];
        $totalPages = max(1, (int) ceil($total / $limit));

        if ($page > $totalPages) {
            $page = $totalPages;

            $result = $productRepository->findCatalog(
                $search,
                $minPrice,
                $maxPrice,
                $categoryId,
                $sort,
                $page,
                $limit
            );
        }

        return $this->render('product/index.html.twig', [
            'products' => $result['products'],
            'total' => $result['total'],
            'search' => $search,
            'minPrice' => $minPriceInput,
            'maxPrice' => $maxPriceInput,
            'sort' => $sort,
            'page' => $page,
            'totalPages' => $totalPages,
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
            'selectedCategory' => $categoryId,
        ]);
    }



    // Afficher le formulaire et enregistrer un nouveau produit
    #[Route('/products/new', name: 'app_product_new')]
    #[IsGranted('ROLE_ADMIN')]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        KernelInterface $kernel
    ): Response {
        // Créer un produit vide
        $product = new Product();

        // Construire le formulaire associé au produit
        $form = $this->createForm(ProductType::class, $product);

        // Récupérer et traiter les données envoyées
        $form->handleRequest($request);

        // Si le formulaire est envoyé et valide
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();

            $this->uploadProductImage($imageFile, $product, $kernel);
            // Préparer l'insertion en base de données
            $entityManager->persist($product);

            // Exécuter l'insertion dans MySQL
            $entityManager->flush();

            // Rediriger vers la liste des produits
            return $this->redirectToRoute('app_products');
        }

        // Afficher le formulaire
        return $this->render('product/new.html.twig', [
            'form' => $form,
        ]);
    }

    // Modifier un produit existant
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/products/{id}/edit', name: 'app_product_edit', methods: ['GET', 'POST'])]
    public function edit(
        int $id,
        Request $request,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager,
        KernelInterface $kernel
    ): Response {
        // Rechercher le produit grâce à son identifiant
        $product = $productRepository->find($id);

        // Si le produit n'existe pas, afficher une erreur 404
        if (!$product) {
            throw $this->createNotFoundException('Produit introuvable.');
        }

        // Créer le formulaire prérempli avec les données actuelles
        $form = $this->createForm(ProductType::class, $product);

        // Traiter les données envoyées par le formulaire
        $form->handleRequest($request);

        // Si le formulaire est envoyé et valide
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->get('imageFile')->getData();

            $this->uploadProductImage($imageFile, $product, $kernel);

            // Enregistrer les modifications dans MySQL
            $entityManager->flush();

            // Retourner à la liste des produits
            return $this->redirectToRoute('app_products');
        }

        // Afficher le formulaire de modification
        return $this->render('product/edit.html.twig', [
            'form' => $form,
            'product' => $product,
        ]);
    }

    // Supprimer un produit
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/products/{id}/delete', name: 'app_product_delete', methods: ['POST'])]
    public function delete(
        int $id,
        Request $request,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Rechercher le produit dans la base de données
        $product = $productRepository->find($id);

        // Vérifier que le produit existe
        if (!$product) {
            throw $this->createNotFoundException('Produit introuvable.');
        }

        // Vérifier le jeton CSRF pour sécuriser la suppression
        if (
            $this->isCsrfTokenValid(
                'delete-product-' . $product->getId(),
                $request->request->get('_token')
            )
        ) {
            // Supprimer le produit de MySQL
            $entityManager->remove($product);
            $entityManager->flush();
        }

        // Retourner à la liste des produits
        return $this->redirectToRoute('app_products');
    }

    // Afficher les détails d'un seul produit


    #[Route('/products/{id}', name: 'app_product_show', methods: ['GET'])]
    public function show(
        int $id,
        ProductRepository $productRepository
    ): Response {
        // Rechercher le produit par son identifiant
        $product = $productRepository->find($id);

        // Afficher une erreur 404 si le produit n'existe pas
        if (!$product) {
            throw $this->createNotFoundException('Produit introuvable.');
        }

        // Envoyer le produit au template de détails
        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }


    /**
     * Enregistre la nouvelle image et met à jour le produit.
     */
    private function uploadProductImage(
        ?UploadedFile $imageFile,
        Product $product,
        KernelInterface $kernel
    ): void {
        // Si aucune nouvelle image n'est sélectionnée,
        // on conserve l'image déjà enregistrée.
        if ($imageFile === null) {
            return;
        }

        // Dossier de destination.
        $uploadDirectory = $kernel->getProjectDir()
            . '/public/images/products';

        // Créer un nom de fichier unique.
        $extension = $imageFile->guessExtension() ?? 'bin';
        $newFilename = bin2hex(random_bytes(16)) . '.' . $extension;

        // Déplacer le fichier envoyé vers le dossier public.
        $imageFile->move($uploadDirectory, $newFilename);

        // Supprimer l'ancienne image locale si elle existe.
        $oldImage = $product->getImage();

        if (
            $oldImage !== null
            && !str_starts_with($oldImage, 'http://')
            && !str_starts_with($oldImage, 'https://')
        ) {
            $oldImagePath = $uploadDirectory . '/' . basename($oldImage);

            if (is_file($oldImagePath)) {
                unlink($oldImagePath);
            }
        }

        // Enregistrer le nouveau nom dans la propriété image.
        $product->setImage($newFilename);
    }

}

<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CartController extends AbstractController
{
    // Afficher le contenu du panier
    #[Route('/cart', name: 'app_cart', methods: ['GET'])]
    public function index(
        Request $request,
        ProductRepository $productRepository
    ): Response {
        // Récupérer le panier depuis la session Symfony.
        // Si aucun panier n'existe, utiliser un tableau vide.
        $cart = $request->getSession()->get('cart', []);

        // Récupérer les produits correspondants aux identifiants du panier
        $products = $productRepository->findBy([
            'id' => array_keys($cart),
        ]);

        // Transmettre les produits et les quantités au template Twig
        return $this->render('cart/index.html.twig', [
            'products' => $products,
            'cart' => $cart,
        ]);
    }

    // Ajouter un produit au panier
    #[Route('/cart/add/{id}', name: 'app_cart_add', methods: ['POST'])]
    public function add(
        int $id,
        Request $request,
        ProductRepository $productRepository
    ): Response {
        // Rechercher le produit dans MySQL
        $product = $productRepository->find($id);

        // Vérifier que le produit existe
        if (!$product) {
            throw $this->createNotFoundException('Produit introuvable.');
        }

        // Vérifier le jeton CSRF envoyé par le formulaire
        if (
            !$this->isCsrfTokenValid(
                'add-to-cart-' . $id,
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException(
                'Jeton CSRF invalide.'
            );
        }


        // Récupérer le panier actuel depuis la session
        $session = $request->getSession();
        $cart = $session->get('cart', []);

        // Vérifier que le produit possède encore du stock
        $currentQuantity = $cart[$id] ?? 0;

        if ($currentQuantity >= $product->getStock()) {
            $this->addFlash('warning', 'Stock insuffisant pour ce produit.');

            return $this->redirectToRoute('app_products');
        }

        // Ajouter une unité au panier
        $cart[$id] = $currentQuantity + 1;

        // Enregistrer le panier mis à jour dans la session
        $session->set('cart', $cart);

        // Afficher un message de confirmation
        $this->addFlash('success', 'Produit ajouté au panier !');

        // Retourner au catalogue
        return $this->redirectToRoute('app_products');
    }

    // Modifier la quantité d'un produit dans le panier
    #[Route('/cart/update/{id}', name: 'app_cart_update', methods: ['POST'])]
    public function update(
        int $id,
        Request $request,
        ProductRepository $productRepository
    ): Response {
        // Vérifier le jeton CSRF
        if (
            !$this->isCsrfTokenValid(
                'update-cart-' . $id,
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // Récupérer le panier et la quantité demandée
        $session = $request->getSession();
        $cart = $session->get('cart', []);
        $quantity = (int) $request->request->get('quantity', 1);

        // Vérifier que le produit existe
        $product = $productRepository->find($id);

        if (!$product || !isset($cart[$id])) {
            $this->addFlash('warning', 'Produit absent du panier.');
            return $this->redirectToRoute('app_cart');
        }

        // Vérifier la quantité et le stock
        if ($quantity < 1) {
            $this->addFlash('warning', 'La quantité doit être au moins 1.');
        } elseif ($quantity > $product->getStock()) {
            $this->addFlash('warning', 'Quantité supérieure au stock disponible.');
        } else {
            $cart[$id] = $quantity;
            $session->set('cart', $cart);
            $this->addFlash('success', 'Quantité mise à jour.');
        }

        return $this->redirectToRoute('app_cart');
    }

    // Supprimer un produit du panier
    #[Route('/cart/remove/{id}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(
        int $id,
        Request $request
    ): Response {
        // Vérifier le jeton CSRF
        if (
            !$this->isCsrfTokenValid(
                'remove-cart-' . $id,
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        // Récupérer le panier
        $session = $request->getSession();
        $cart = $session->get('cart', []);

        // Retirer le produit s'il est présent
        unset($cart[$id]);

        // Enregistrer le panier mis à jour
        $session->set('cart', $cart);

        $this->addFlash('success', 'Produit retiré du panier.');

        return $this->redirectToRoute('app_cart');
    }

}

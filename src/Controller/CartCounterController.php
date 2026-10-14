<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CartCounterController extends AbstractController
{
    #[Route('/cart/counter', name: 'app_cart_counter')]
    public function index(Request $request): Response
    {
        // Récupérer le panier depuis la session Symfony
        $cart = $request->getSession()->get('cart', []);

        // Additionner les quantités de tous les produits
        $totalItems = array_sum($cart);

        // Afficher le compteur
        return $this->render('cart_counter/index.html.twig', [
            'totalItems' => $totalItems,
        ]);
    }
}

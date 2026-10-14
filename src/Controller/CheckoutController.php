<?php

namespace App\Controller;
use App\Entity\Order;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\OrderItem;

final class CheckoutController extends AbstractController
{
    #[Route('/checkout', name: 'app_checkout', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        ProductRepository $productRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $cart = $request->getSession()->get('cart', []);

        if (empty($cart)) {
            $this->addFlash('warning', 'Votre panier est vide.');

            return $this->redirectToRoute('app_products');
        }

        $products = $productRepository->findBy([
            'id' => array_keys($cart),
        ]);

        $total = 0;

        foreach ($products as $product) {
            $quantity = $cart[$product->getId()];
            $total += (float) $product->getPrice() * $quantity;
        }

        // Traiter le formulaire lorsque le client le soumet
        if ($request->isMethod('POST')) {


            // Vérifier que le stock est suffisant avant de valider la commande
            foreach ($products as $product) {
                $quantity = (int) $cart[$product->getId()];

                if ($quantity > $product->getStock()) {
                    $this->addFlash(
                        'danger',
                        'Stock insuffisant pour le produit : ' . $product->getName()
                    );

                    return $this->redirectToRoute('app_cart');
                }
            }

            // Récupérer les informations envoyées par le formulaire
            $fullName = trim($request->request->get('fullName', ''));
            $email = trim($request->request->get('email', ''));
            $phone = trim($request->request->get('phone', ''));
            $address = trim($request->request->get('address', ''));
            $city = trim($request->request->get('city', ''));

            // Vérifier que les champs obligatoires sont remplis
            if (
                $fullName === '' ||
                $email === '' ||
                $phone === '' ||
                $address === '' ||
                $city === ''
            ) {
                $this->addFlash(
                    'danger',
                    'Veuillez remplir tous les champs obligatoires.'
                );
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                // Vérifier le format de l'adresse e-mail
                $this->addFlash(
                    'danger',
                    'Veuillez saisir une adresse e-mail valide.'
                );
            } else {
                // Créer une nouvelle commande
                $order = new Order();
                // Associer la commande à l'utilisateur actuellement connecté.
                // Si le client n'est pas connecté, getUser() retourne null.
                $order->setUser($this->getUser());

                // Enregistrer les informations du client
                $order->setFullName($fullName);
                $order->setEmail($email);
                $order->setPhone($phone);
                $order->setAddress($address);
                $order->setCity($city);

                // Enregistrer le code postal s'il est renseigné
                $postalCode = trim($request->request->get('postalCode', ''));
                $order->setPostalCode($postalCode !== '' ? $postalCode : null);

                // Enregistrer le montant total
                $order->setTotal(number_format($total, 2, '.', ''));

                // Définir le statut initial et la date de création
                $order->setStatus('En attente');
                $order->setCreatedAt(new \DateTimeImmutable());


                // Enregistrer d'abord la commande pour obtenir son identifiant
                $entityManager->persist($order);
                $entityManager->flush();

                // Enregistrer chaque produit de la commande
                foreach ($products as $product) {
                    $quantity = (int) $cart[$product->getId()];

                    // Créer une ligne de commande
                    $orderItem = new OrderItem();

                    // Associer la ligne à la commande et au produit
                    $orderItem->setCustomerOrder($order);
                    $orderItem->setProduct($product);

                    // Enregistrer la quantité achetée
                    $orderItem->setQuantity($quantity);

                    // Conserver le prix du produit au moment de l'achat
                    $orderItem->setUnitPrice(
                        number_format((float) $product->getPrice(), 2, '.', '')
                    );

                    $entityManager->persist($orderItem);

                }

                // Enregistrer toutes les lignes de commande
                $entityManager->flush();


                // Conserver l'identifiant de la commande à payer dans la session.
// Cela permettra aussi aux clients non connectés d'accéder au paiement.
                $request->getSession()->set(
                    'pending_payment_order_id',
                    $order->getId()
                );

                // Rediriger le client vers la page de paiement simulé.
                return $this->redirectToRoute('app_payment_show', [
                    'id' => $order->getId(),
                ]);
            }

        }

        return $this->render('checkout/index.html.twig', [
            'products' => $products,
            'cart' => $cart,
            'total' => $total,
        ]);
    }
}

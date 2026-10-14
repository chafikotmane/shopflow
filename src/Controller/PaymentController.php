<?php

namespace App\Controller;

use App\Entity\Order;
use App\Repository\OrderItemRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\DBAL\LockMode;

final class PaymentController extends AbstractController
{
    // Afficher la page de paiement simulé.
    #[Route(
        '/paiement/{id}',
        name: 'app_payment_show',
        methods: ['GET']
    )]
    public function show(
        int $id,
        Request $request,
        OrderRepository $orderRepository
    ): Response {

        $order = $this->getAuthorizedOrder(
            $id,
            $request,
            $orderRepository
        );


        return $this->render('payment/show.html.twig', [
            'order' => $order,
        ]);
    }

    // Simuler la réussite d'un paiement.


    #[Route(
        '/paiement/{id}/simuler-succes',
        name: 'app_payment_success',
        methods: ['POST']
    )]
    public function success(
        int $id,
        Request $request,
        OrderRepository $orderRepository,
        OrderItemRepository $orderItemRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Vérifier le jeton CSRF avant de traiter le paiement.
        if (
            !$this->isCsrfTokenValid(
                'payment_' . $id,
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        // Vérifier que l'utilisateur a accès à cette commande.
        $order = $this->getAuthorizedOrder(
            $id,
            $request,
            $orderRepository
        );

        // Toutes les modifications doivent réussir ensemble.
        $connection = $entityManager->getConnection();

        try {
            $connection->beginTransaction();

            // Verrouiller la commande jusqu'à la fin de la transaction.
            $entityManager->lock($order, LockMode::PESSIMISTIC_WRITE);

            // Recharger le statut après l'obtention du verrou.
            $entityManager->refresh($order);

            // Ne jamais traiter deux fois un paiement déjà réussi.
            if ($order->getPaymentStatus() === 'Payé') {
                $connection->commit();

                $this->addFlash('info', 'Cette commande est déjà payée.');

                return $this->redirectToRoute(
                    $this->getUser() ? 'app_my_orders' : 'app_products'
                );
            }

            // Un paiement échoué ne peut pas être relancé ici.
            if ($order->getPaymentStatus() !== 'En attente') {
                $connection->commit();

                $this->addFlash(
                    'danger',
                    'Ce paiement ne peut plus être traité.'
                );

                return $this->redirectToRoute('app_payment_show', [
                    'id' => $order->getId(),
                ]);
            }

            // Charger les articles de la commande.
            $items = $orderItemRepository->findBy([
                'customerOrder' => $order,
            ]);

            // Verrouiller chaque produit et vérifier tout le stock.
            foreach ($items as $item) {
                $product = $item->getProduct();

                $entityManager->lock(
                    $product,
                    LockMode::PESSIMISTIC_WRITE
                );

                // Actualiser le stock après avoir obtenu le verrou.
                $entityManager->refresh($product);

                if ($item->getQuantity() > $product->getStock()) {
                    // Le paiement ne peut pas aboutir faute de stock.
                    $order->setPaymentStatus('Échoué');

                    // La commande ne peut pas être confirmée.
                    $order->setStatus('Annulée');

                    $entityManager->flush();
                    $connection->commit();

                    $this->addFlash(
                        'danger',
                        'Stock insuffisant : paiement non confirmé.'
                    );

                    return $this->redirectToRoute('app_payment_show', [
                        'id' => $order->getId(),
                    ]);
                }
            }

            // Diminuer le stock seulement après toutes les vérifications.
            foreach ($items as $item) {
                $product = $item->getProduct();

                $product->setStock(
                    $product->getStock() - $item->getQuantity()
                );
            }

            // Le paiement a réussi.
            $order->setPaymentStatus('Payé');

            // La commande est maintenant confirmée.
            $order->setStatus('Confirmée');

            $entityManager->flush();
            $connection->commit();

        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $exception;
        }

        // Vider le panier après confirmation du paiement.
        if (
            (int) $request->getSession()->get('pending_payment_order_id')
            === $order->getId()
        ) {
            $request->getSession()->remove('cart');
        }

        $this->addFlash(
            'success',
            'Paiement simulé réussi pour la commande n°'
            . $order->getId()
            . '. Aucun argent réel n’a été débité.'
        );

        return $this->redirectToRoute(
            $this->getUser() ? 'app_my_orders' : 'app_products'
        );
    }


    // Simuler un paiement refusé sans diminuer le stock.

    #[Route(
        '/paiement/{id}/simuler-refus',
        name: 'app_payment_failure',
        methods: ['POST']
    )]
    public function failure(
        int $id,
        Request $request,
        OrderRepository $orderRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Vérifier le jeton CSRF du formulaire.
        if (
            !$this->isCsrfTokenValid(
                'payment_' . $id,
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException(
                'Jeton de sécurité invalide.'
            );
        }

        // Vérifier les droits d'accès à la commande.
        $order = $this->getAuthorizedOrder(
            $id,
            $request,
            $orderRepository
        );

        $connection = $entityManager->getConnection();

        try {
            // Démarrer une transaction pour protéger le statut.
            $connection->beginTransaction();

            // Empêcher une autre requête de modifier cette commande simultanément.
            $entityManager->lock(
                $order,
                LockMode::PESSIMISTIC_WRITE
            );

            // Relire le statut après avoir obtenu le verrou.
            $entityManager->refresh($order);

            if ($order->getPaymentStatus() === 'En attente') {
                // Refuser uniquement un paiement encore en attente.
                $order->setPaymentStatus('Échoué');
                $order->setStatus('Annulée');

                $entityManager->flush();
                $connection->commit();

                $this->addFlash(
                    'warning',
                    'Paiement simulé refusé. Aucun argent réel n’a été débité.'
                );
            } else {
                // Ne jamais remplacer Payé par Échoué.
                $connection->commit();

                $this->addFlash(
                    'info',
                    'Ce paiement a déjà été traité et son statut est conservé.'
                );
            }
        } catch (\Throwable $exception) {
            // Annuler les modifications en cas d'erreur.
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $exception;
        }

        return $this->redirectToRoute(
            $this->getUser() ? 'app_my_orders' : 'app_products'
        );
    }


    // Vérifier l'accès à une commande.
    private function getAuthorizedOrder(
        int $id,
        Request $request,
        OrderRepository $orderRepository
    ): Order {
        // Rechercher la commande dans la base de données.
        $order = $orderRepository->find($id);

        // Si la commande n'existe pas, retourner une erreur 404.
        if (!$order) {
            throw $this->createNotFoundException(
                'Commande introuvable.'
            );
        }

        // Récupérer l'identifiant de la commande invitée stocké en session.
        $pendingOrderId = $request->getSession()->get(
            'pending_payment_order_id'
        );

        // CAS 1 : la commande appartient à un compte utilisateur.
        if ($order->getUser() !== null) {

            // Autoriser uniquement le propriétaire connecté.
            if (
                $this->getUser() !== null
                && $order->getUser()->getId() === $this->getUser()->getId()
            ) {
                return $order;
            }

            // Refuser l'accès aux commandes des autres utilisateurs.
            throw $this->createNotFoundException(
                'Commande introuvable.'
            );
        }

        // CAS 2 : la commande a été créée par un invité.
        // Vérifier que son identifiant correspond à celui de la session.
        if (
            $pendingOrderId !== null
            && (int) $pendingOrderId === $order->getId()
        ) {
            // Autoriser l'accès, même si l'utilisateur s'est connecté
            // entre-temps dans ce même navigateur.
            return $order;
        }

        // Refuser l'accès si la session ne permet pas d'identifier la commande.
        throw $this->createNotFoundException(
            'Commande introuvable.'
        );
    }


}

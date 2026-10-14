<?php

namespace App\Controller;

use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class OrderController extends AbstractController
{
    #[IsGranted('ROLE_ADMIN')]
    #[Route('/admin/orders', name: 'app_admin_orders')]
    public function index(OrderRepository $orderRepository): Response
    {
        // Récupérer toutes les commandes, de la plus récente à la plus ancienne
        $orders = $orderRepository->findBy([], ['createdAt' => 'DESC']);

        // Envoyer les commandes au template Twig
        return $this->render('order/index.html.twig', [
            'orders' => $orders,
        ]);
    }

    #[IsGranted('ROLE_ADMIN')]
    #[Route('/admin/orders/{id}/status', name: 'app_admin_order_status', methods: ['POST'])]
    public function updateStatus(
        int $id,
        Request $request,
        OrderRepository $orderRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // Rechercher la commande par son identifiant
        $order = $orderRepository->find($id);

        // Vérifier que la commande existe
        if (!$order) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        // Vérifier le jeton CSRF pour sécuriser la modification
        if (
            !$this->isCsrfTokenValid(
                'update-status-' . $order->getId(),
                $request->request->get('_token')
            )
        ) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        // Récupérer le nouveau statut envoyé par le formulaire
        $status = $request->request->get('status');

        // Autoriser uniquement ces quatre statuts
        $allowedStatuses = [
            'En attente',
            'En préparation',
            'Expédiée',
            'Livrée',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            $this->addFlash('danger', 'Statut invalide.');

            return $this->redirectToRoute('app_admin_orders');
        }

        // Modifier et enregistrer le statut
        $order->setStatus($status);
        $entityManager->flush();

        $this->addFlash('success', 'Le statut de la commande a été mis à jour.');

        return $this->redirectToRoute('app_admin_orders');
    }

    // Autoriser uniquement les utilisateurs connectés.
    #[IsGranted('ROLE_USER')]
    #[Route('/mes-commandes', name: 'app_my_orders', methods: ['GET'])]
    public function myOrders(OrderRepository $orderRepository): Response
    {
        // Récupérer uniquement les commandes de l'utilisateur connecté.
        $orders = $orderRepository->findBy(
            ['user' => $this->getUser()],
            ['createdAt' => 'DESC']
        );

        // Afficher la page avec les commandes récupérées.
        return $this->render('order/my_orders.html.twig', [
            'orders' => $orders,
        ]);
    }


    // Réserver cette page aux utilisateurs connectés.
    #[IsGranted('ROLE_USER')]
    #[Route('/mes-commandes/{id}', name: 'app_my_order_show', methods: ['GET'])]
    public function showMyOrder(
        int $id,
        OrderRepository $orderRepository,
        \App\Repository\OrderItemRepository $orderItemRepository
    ): Response {
        // Rechercher la commande par son identifiant.
        $order = $orderRepository->find($id);

        // Ne pas révéler l'existence d'une commande inaccessible.
        if (
            !$order ||
            $order->getUser()?->getId() !== $this->getUser()->getId()
        ) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        // Récupérer les lignes de cette commande uniquement.
        $items = $orderItemRepository->findBy([
            'customerOrder' => $order,
        ]);

        // Envoyer la commande et ses produits au template.
        return $this->render('order/show_my_order.html.twig', [
            'order' => $order,
            'items' => $items,
        ]);
    }


    #[IsGranted('ROLE_USER')]
    #[Route('/mes-commandes/{id}/facture', name: 'app_my_order_invoice', methods: ['GET'])]
    public function downloadInvoice(
        int $id,
        OrderRepository $orderRepository,
        \App\Repository\OrderItemRepository $orderItemRepository
    ): Response {
        // Récupérer la commande demandée.
        $order = $orderRepository->find($id);

        // Vérifier que la commande existe et appartient à l'utilisateur connecté.
        if (
            !$order ||
            $order->getUser()?->getId() !== $this->getUser()->getId()
        ) {
            throw $this->createNotFoundException('Commande introuvable.');
        }

        // Récupérer les produits de cette commande.
        $items = $orderItemRepository->findBy([
            'customerOrder' => $order,
        ]);

        // Générer le contenu HTML de la facture avec Twig.
        $html = $this->renderView('order/invoice.html.twig', [
            'order' => $order,
            'items' => $items,
        ]);

        // Créer le document PDF à partir du HTML.
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Télécharger le PDF avec un nom de fichier explicite.
        return new Response(
            $dompdf->output(),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="facture-commande-' . $order->getId() . '.pdf"',
            ]
        );
    }

}

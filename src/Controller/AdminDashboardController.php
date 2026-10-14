<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    #[Route('/admin/dashboard', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(
        ProductRepository $productRepository,
        CategoryRepository $categoryRepository,
        OrderRepository $orderRepository,
        EntityManagerInterface $entityManager
    ): Response {
        // ==========================================
        // 1. STATISTIQUES GÉNÉRALES
        // ==========================================

        // Nombre total de produits.
        $totalProducts = $productRepository->count([]);

        // Nombre total de catégories.
        $totalCategories = $categoryRepository->count([]);

        // Nombre total de commandes.
        $totalOrders = $orderRepository->count([]);

        // Nombre de commandes dont le paiement est confirmé.
        $paidOrders = $orderRepository->count([
            'paymentStatus' => 'Payé',
        ]);

        // ==========================================
        // 2. CHIFFRE D'AFFAIRES TOTAL
        // ==========================================

        // Calculer le total des commandes payées.
        $revenue = $entityManager->createQuery(
            'SELECT SUM(o.total)
             FROM App\Entity\Order o
             WHERE o.paymentStatus = :paymentStatus'
        )
            ->setParameter('paymentStatus', 'Payé')
            ->getSingleScalarResult();

        // ==========================================
        // 3. CINQ DERNIÈRES COMMANDES
        // ==========================================

        // Récupérer les cinq commandes les plus récentes.
        $recentOrders = $orderRepository->findBy(
            [],
            ['createdAt' => 'DESC'],
            5
        );

        // ==========================================
        // 4. PRÉPARATION DU GRAPHIQUE DES VENTES
        // ==========================================

        // Premier jour du mois actuel.
        $startDate = new \DateTimeImmutable('first day of this month');

        // Reculer de cinq mois pour afficher six mois au total.
        $startDate = $startDate->modify('-5 months');

        // Premier jour du mois suivant les six mois affichés.
        $endDate = $startDate->modify('+6 months');

        // Récupérer les commandes payées de cette période.
        // YEAR() et MONTH() ne sont plus utilisés dans la requête DQL.
        $paidOrdersForChart = $orderRepository->createQueryBuilder('o')
            ->where('o.paymentStatus = :paymentStatus')
            ->andWhere('o.createdAt >= :startDate')
            ->andWhere('o.createdAt < :endDate')
            ->setParameter('paymentStatus', 'Payé')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('o.createdAt', 'ASC')
            ->getQuery()
            ->getResult();

        // Noms abrégés des mois en français.
        $monthNames = [
            1 => 'Janv.',
            2 => 'Févr.',
            3 => 'Mars',
            4 => 'Avr.',
            5 => 'Mai',
            6 => 'Juin',
            7 => 'Juil.',
            8 => 'Août',
            9 => 'Sept.',
            10 => 'Oct.',
            11 => 'Nov.',
            12 => 'Déc.',
        ];

        // Initialiser les six mois avec un chiffre d'affaires de zéro.
        $salesByMonth = [];

        for ($i = 0; $i < 6; $i++) {
            // Calculer le mois à afficher.
            $date = $startDate->modify("+{$i} months");

            // Clé unique au format année-mois, par exemple 2026-10.
            $key = $date->format('Y-m');

            // Créer une entrée pour le mois.
            $salesByMonth[$key] = [
                'label' => $monthNames[(int) $date->format('n')]
                    . ' ' . $date->format('Y'),
                'revenue' => 0.0,
            ];
        }

        // Ajouter le montant de chaque commande payée au mois correspondant.
        foreach ($paidOrdersForChart as $order) {
            // Récupérer l'année et le mois de création de la commande.
            $key = $order->getCreatedAt()->format('Y-m');

            // Vérifier que le mois existe dans les six mois affichés.
            if (isset($salesByMonth[$key])) {
                // Convertir le montant en nombre et additionner les ventes.
                $salesByMonth[$key]['revenue'] +=
                    (float) $order->getTotal();
            }
        }

        // ==========================================
        // 5. PRÉPARATION DU GRAPHIQUE DES STATUTS
        // ==========================================

        // Compter les commandes pour chaque statut.
        $statusRows = $orderRepository->createQueryBuilder('o')
            ->select('o.status AS status')
            ->addSelect('COUNT(o.id) AS total')
            ->groupBy('o.status')
            ->orderBy('o.status', 'ASC')
            ->getQuery()
            ->getArrayResult();

        // Tableaux destinés au graphique.
        $statusLabels = [];
        $statusCounts = [];

        // Séparer les noms des statuts et leurs nombres.
        foreach ($statusRows as $row) {
            $statusLabels[] = $row['status'];
            $statusCounts[] = (int) $row['total'];
        }

        // ==========================================
        // 6. AFFICHAGE DU DASHBOARD
        // ==========================================

        return $this->render('admin/dashboard.html.twig', [
            // Statistiques générales.
            'totalProducts' => $totalProducts,
            'totalCategories' => $totalCategories,
            'totalOrders' => $totalOrders,
            'paidOrders' => $paidOrders,

            // Éviter une valeur nulle si aucune commande n'est payée.
            'revenue' => $revenue ?? 0,

            // Dernières commandes.
            'recentOrders' => $recentOrders,

            // Données du graphique des ventes mensuelles.
            'salesLabels' => array_column(
                array_values($salesByMonth),
                'label'
            ),
            'salesData' => array_column(
                array_values($salesByMonth),
                'revenue'
            ),

            // Données du graphique des statuts.
            'statusLabels' => $statusLabels,
            'statusData' => $statusCounts,
        ]);
    }
}

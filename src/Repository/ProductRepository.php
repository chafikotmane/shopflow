<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    private function createCatalogQuery(
        string $search,
        ?float $minPrice,
        ?float $maxPrice,
        ?int $categoryId
    ): QueryBuilder {
        $qb = $this->createQueryBuilder('p');

        if ($search !== '') {
            $qb->andWhere('p.name LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        if ($minPrice !== null) {
            $qb->andWhere('p.price >= :minPrice')
                ->setParameter('minPrice', $minPrice);
        }

        if ($maxPrice !== null) {
            $qb->andWhere('p.price <= :maxPrice')
                ->setParameter('maxPrice', $maxPrice);
        }

        if ($categoryId !== null) {
            $qb->andWhere('IDENTITY(p.category) = :categoryId')
                ->setParameter('categoryId', $categoryId);
        }

        return $qb;
    }

    public function findCatalog(
        string $search,
        ?float $minPrice,
        ?float $maxPrice,
        ?int $categoryId,
        string $sort,
        int $page,
        int $limit
    ): array {
        $countQuery = $this->createCatalogQuery(
            $search,
            $minPrice,
            $maxPrice,
            $categoryId
        );

        $total = (int) $countQuery
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $qb = $this->createCatalogQuery(
            $search,
            $minPrice,
            $maxPrice,
            $categoryId
        );

        switch ($sort) {
            case 'price_asc':
                $qb->orderBy('p.price', 'ASC');
                break;

            case 'price_desc':
                $qb->orderBy('p.price', 'DESC');
                break;

            case 'name_desc':
                $qb->orderBy('p.name', 'DESC');
                break;

            case 'name_asc':
            default:
                $qb->orderBy('p.name', 'ASC');
                break;
        }

        $offset = ($page - 1) * $limit;

        $products = $qb
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'products' => $products,
            'total' => $total,
        ];
    }
}

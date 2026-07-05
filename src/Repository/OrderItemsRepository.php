<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\TopProductStats;
use App\Entity\OrderItems;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class OrderItemsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, OrderItems::class);
  }

  public function add(OrderItems $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(OrderItems $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  /**
   * Get top selling products with sales statistics
   *
   * @return TopProductStats[]
   */
  public function getTopSellingProducts(int $limit = 5): array
  {
    $conn = $this->getEntityManager()->getConnection();

    $sql = "
            SELECT 
                p.title as name,
                p.price as price,
                COALESCE(SUM(oi.quantity), 0) as quantitySold,
                COALESCE(SUM(o.total), 0.0) as totalSales
            FROM products p
            LEFT JOIN order_items oi ON p.id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.id
            GROUP BY p.id, p.title, p.price
            ORDER BY quantitySold DESC
            LIMIT :limit
        ";

    $stmt = $conn->prepare($sql);

    $results = $stmt->executeQuery()->fetchAllAssociative();

    return array_map(
      fn($row) => new TopProductStats(
        name: $row['name'],
        price: (float)$row['price'],
        quantitySold: (int)$row['quantitySold'],
        totalSales: (float)$row['totalSales']
      ),
      $results
    );
  }
}

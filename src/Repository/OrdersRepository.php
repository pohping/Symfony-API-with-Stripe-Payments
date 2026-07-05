<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Orders;
use App\Entity\Users;
use App\Service\QueryBuilderService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class OrdersRepository extends ServiceEntityRepository
{
  public function __construct(
    ManagerRegistry $registry,
    private readonly QueryBuilderService $queryBuilderService,
  ) {
    parent::__construct($registry, Orders::class);
  }

  public function add(Orders $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(Orders $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function findByUser(Users $user): Paginator
  {
    $qb = $this->createQueryBuilder('o')
      ->where('o.customer = :user')
      ->setParameter('user', $user)
      ->addCriteria($this->queryBuilderService->createCriteria());

    return new Paginator($qb->getQuery());
  }

  public function findAllByApi(): Paginator
  {
    $qb = $this->createQueryBuilder('o')
      ->addCriteria($this->queryBuilderService->createCriteria());

    return new Paginator($qb->getQuery());
  }

  public function countTotalOrders(): int
  {
    return (int) $this->createQueryBuilder('o')
      ->select('COUNT(o.id)')
      ->getQuery()
      ->getSingleScalarResult();
  }

  public function sumTotalSales(): float
  {
    $result = $this->createQueryBuilder('o')
      ->select('SUM(o.total)')
      ->getQuery()
      ->getSingleScalarResult();

    return $result !== null ? (float)$result : 0.0;
  }

  /**
   * Get top selling products by month
   */
  public function getSalesLast12Months(): array
  {
    $conn = $this->getEntityManager()->getConnection();

    $sql = "
            WITH months AS (
                SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL n MONTH), '%Y-%m-01') AS month_start
                FROM (SELECT 0 AS n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3
                      UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7
                      UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11) AS nums
            ),
            sales_per_month AS (
                SELECT DATE_FORMAT(created_at, '%Y-%m-01') AS month_start, 
                       SUM(total) AS total_sales
                FROM orders
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                GROUP BY DATE_FORMAT(created_at, '%Y-%m-01')
            )
            SELECT 
                m.month_start AS month,
                IFNULL(s.total_sales, 0) AS totalSales
            FROM months m
            LEFT JOIN sales_per_month s ON m.month_start = s.month_start
            ORDER BY m.month_start";

    $stmt = $conn->executeQuery($sql);

    return $stmt->fetchAllAssociative();
  }
}

<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Orders;
use App\Entity\Products;
use App\Entity\Reviews;
use App\Entity\Users;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\Persistence\ManagerRegistry;

class ReviewsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, Reviews::class);
  }

  public function add(Reviews $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(Reviews $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  /**
   * Find reviews by product
   *
   * @return Reviews[]
   */
  public function findByProduct(Products $product): array
  {
    return $this->createQueryBuilder('r')
      ->where('r.product = :product')
      ->setParameter('product', $product)
      ->addCriteria($this->getApiCriteria())
      ->getQuery()
      ->getResult();
  }

  /**
   * Find reviews by order
   *
   * @return Reviews[]
   */
  public function findByOrder(Orders $order): array
  {
    return $this->createQueryBuilder('r')
      ->innerJoin('r.product', 'p')
      ->innerJoin('p.orderItems', 'oi')
      ->where('oi.order = :order')
      ->andWhere('r.user = :user')
      ->setParameter('order', $order)
      ->setParameter('user', $order->getCustomer())
      ->getQuery()
      ->getResult();
  }

  /**
   * Check if user already reviewed a product
   */
  public function isReviewed(Users $user, Products $product): bool
  {
    return (bool) $this->createQueryBuilder('r')
      ->select('COUNT(r.id)')
      ->where('r.user = :user')
      ->andWhere('r.product = :product')
      ->setParameter('user', $user)
      ->setParameter('product', $product)
      ->getQuery()
      ->getSingleScalarResult();
  }

  /**
   * Get review metadata for a product
   */
  public function getMetaByProduct(Products $product): array
  {
    $rsm = new ResultSetMapping();
    $rsm->addScalarResult('average_rating', 'averageRating', Types::FLOAT)
      ->addScalarResult('rating_count', 'ratingCount', Types::SMALLINT)
      ->addScalarResult('individual_rating_count', 'individualRatingCount', Types::JSON);

    $sql = "
            WITH rating_stats AS (
                SELECT 
                    COUNT(*) as rating_count,
                    AVG(rating) as average_rating,
                    JSON_OBJECT(
                        '1', COUNT(CASE WHEN rating = 1 THEN 1 END),
                        '2', COUNT(CASE WHEN rating = 2 THEN 1 END),
                        '3', COUNT(CASE WHEN rating = 3 THEN 1 END),
                        '4', COUNT(CASE WHEN rating = 4 THEN 1 END),
                        '5', COUNT(CASE WHEN rating = 5 THEN 1 END)
                    ) as individual_rating_count
                FROM reviews
                WHERE product_id = :productId
            )
            SELECT * FROM rating_stats";

    $query = $this->getEntityManager()->createNativeQuery($sql, $rsm)
      ->setParameter('productId', $product->getId());

    return $query->getOneOrNullResult() ?? [
      'averageRating' => 0.0,
      'ratingCount' => 0,
      'individualRatingCount' => []
    ];
  }
}

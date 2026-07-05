<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Discounts;
use App\Entity\Products;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

class DiscountsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, Discounts::class);
  }

  public function add(Discounts $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(Discounts $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  /**
   * Find active discount for a product
   */
  public function findActiveDiscountByProduct(Products $product): ?Discounts
  {
    return $this->createQueryBuilder('d')
      ->where('d.product = :product')
      ->andWhere(':currentDate BETWEEN d.startAt AND d.endAt')
      ->setParameter('product', $product)
      ->setParameter('currentDate', new \DateTimeImmutable(), Types::DATETIME_IMMUTABLE)
      ->orderBy('d.createdAt', 'DESC')
      ->setMaxResults(1)
      ->getQuery()
      ->getOneOrNullResult();
  }

  /**
   * Find all active discounts
   *
   * @return Discounts[]
   */
  public function findActiveDiscounts(): array
  {
    return $this->createQueryBuilder('d')
      ->where(':currentDate BETWEEN d.startAt AND d.endAt')
      ->setParameter('currentDate', new \DateTimeImmutable(), Types::DATETIME_IMMUTABLE)
      ->orderBy('d.createdAt', 'DESC')
      ->getQuery()
      ->getResult();
  }

  /**
   * Find discounts by product IDs
   *
   * @param int[] $productIds
   * @return Discounts[]
   */
  public function findActiveDiscountsByProductIds(array $productIds): array
  {
    return $this->createQueryBuilder('d')
      ->where('d.product IN (:productIds)')
      ->andWhere(':currentDate BETWEEN d.startAt AND d.endAt')
      ->setParameter('productIds', $productIds, Types::SIMPLE_ARRAY)
      ->setParameter('currentDate', new \DateTimeImmutable(), Types::DATETIME_IMMUTABLE)
      ->getQuery()
      ->getResult();
  }
}

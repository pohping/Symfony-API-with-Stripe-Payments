<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Categories;
use App\Entity\Options;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class OptionsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, Options::class);
  }

  public function save(Options $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(Options $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  /**
   * Find options by category
   *
   * @return Options[]
   */
  public function findByCategory(Categories $category): array
  {
    return $this->createQueryBuilder('o')
      ->where('o.category = :category')
      ->setParameter('category', $category)
      ->orderBy('o.name', 'ASC')
      ->getQuery()
      ->getResult();
  }

  /**
   * Find options for API (with variants)
   *
   * @return Options[]
   */
  public function findByApi(): array
  {
    return $this->createQueryBuilder('o')
      ->leftJoin('o.variants', 'v')
      ->addSelect('v')
      ->orderBy('o.name', 'ASC')
      ->addOrderBy('v.name', 'ASC')
      ->getQuery()
      ->getResult();
  }
}

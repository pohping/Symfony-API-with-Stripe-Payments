<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\OptionVariants;
use App\Service\QueryBuilderService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class OptionVariantsRepository extends ServiceEntityRepository
{
  public function __construct(
    ManagerRegistry $registry,
    private readonly QueryBuilderService $queryBuilderService,
  ) {
    parent::__construct($registry, OptionVariants::class);
  }

  public function save(OptionVariants $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(OptionVariants $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  /**
   * Find all option variants with API criteria applied
   *
   * @return OptionVariants[]
   */
  public function findAll(): array
  {
    return $this->createQueryBuilder('ov')
      ->addCriteria($this->queryBuilderService->createCriteria())
      ->getQuery()
      ->getResult();
  }

  /**
   * Find option variants by option ID
   *
   * @return OptionVariants[]
   */
  public function findByOption(int $optionId): array
  {
    return $this->createQueryBuilder('ov')
      ->where('ov.option = :optionId')
      ->setParameter('optionId', $optionId)
      ->orderBy('ov.name', 'ASC')
      ->getQuery()
      ->getResult();
  }
}

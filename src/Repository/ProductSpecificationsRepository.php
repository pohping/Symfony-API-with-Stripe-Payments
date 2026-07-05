<?php

namespace App\Repository;

use App\Entity\ProductSpecifications;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProductSpecifications>
 *
 * @method ProductSpecifications|null find($id, $lockMode = null, $lockVersion = null)
 * @method ProductSpecifications|null findOneBy(array $criteria, array $orderBy = null)
 * @method ProductSpecifications[]    findAll()
 * @method ProductSpecifications[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProductSpecificationsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, ProductSpecifications::class);
  }

  public function save(ProductSpecifications $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(ProductSpecifications $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }
}

<?php

namespace App\Repository;

use App\Entity\ProductAttributes;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProductAttributes>
 *
 * @method ProductAttributes|null find($id, $lockMode = null, $lockVersion = null)
 * @method ProductAttributes|null findOneBy(array $criteria, array $orderBy = null)
 * @method ProductAttributes[]    findAll()
 * @method ProductAttributes[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ProductAttributesRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, ProductAttributes::class);
  }

  public function save(ProductAttributes $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(ProductAttributes $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }
}

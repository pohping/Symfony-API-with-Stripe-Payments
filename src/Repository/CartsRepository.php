<?php

namespace App\Repository;

use App\Entity\Carts;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Carts>
 *
 * @method Carts|null find($id, $lockMode = null, $lockVersion = null)
 * @method Carts|null findOneBy(array $criteria, array $orderBy = null)
 * @method Carts[]    findAll()
 * @method Carts[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CartsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, Carts::class);
  }

  public function add(Carts $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(Carts $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }
}

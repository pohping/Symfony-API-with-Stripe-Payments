<?php

namespace App\Repository;

use App\Entity\Overviews;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Overviews>
 *
 * @method Overviews|null find($id, $lockMode = null, $lockVersion = null)
 * @method Overviews|null findOneBy(array $criteria, array $orderBy = null)
 * @method Overviews[]    findAll()
 * @method Overviews[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OverviewsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, Overviews::class);
  }

  public function save(Overviews $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(Overviews $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }
}

<?php

namespace App\Repository;

use App\Entity\ReviewRequest;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * 
 * @extends ServiceEntityRepository<ReviewRequest>
 *
 * @method ReviewRequest|null find($id, $lockMode = null, $lockVersion = null)
 * @method ReviewRequest|null findOneBy(array $criteria, array $orderBy = null)
 * @method ReviewRequest[]    findAll()
 * @method ReviewRequest[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ReviewRequestRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, ReviewRequest::class);
  }

  public function add(ReviewRequest $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(ReviewRequest $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }
}

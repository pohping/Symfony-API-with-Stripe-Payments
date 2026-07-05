<?php

namespace App\Repository;

use App\Entity\EmailChangeRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmailChangeRequest>
 *
 * @method EmailChangeRequest|null find($id, $lockMode = null, $lockVersion = null)
 * @method EmailChangeRequest|null findOneBy(array $criteria, array $orderBy = null)
 * @method EmailChangeRequest[]    findAll()
 * @method EmailChangeRequest[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class EmailChangeRequestRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, EmailChangeRequest::class);
  }

  public function findByUserId(string $id): ?EmailChangeRequest
  {
    $query = $this->createQueryBuilder('e')
      ->where('e.user = :id')
      ->setParameter('id', $id)->getQuery();

    return $query->getOneOrNullResult();
  }
}

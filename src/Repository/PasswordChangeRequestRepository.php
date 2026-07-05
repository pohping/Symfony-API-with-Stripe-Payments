<?php

namespace App\Repository;

use App\Entity\PasswordChangeRequest;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PasswordChangeRequest>
 *
 * @method PasswordChangeRequest|null find($id, $lockMode = null, $lockVersion = null)
 * @method PasswordChangeRequest|null findOneBy(array $criteria, array $orderBy = null)
 * @method PasswordChangeRequest[]    findAll()
 * @method PasswordChangeRequest[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PasswordChangeRequestRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, PasswordChangeRequest::class);
  }
}

<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\UserPasswordResets;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserPasswordResets>
 *
 * @method UserPasswordResets|null find($id, $lockMode = null, $lockVersion = null)
 * @method UserPasswordResets|null findOneBy(array $criteria, array $orderBy = null)
 * @method UserPasswordResets[]    findAll()
 * @method UserPasswordResets[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserPasswordResetsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, UserPasswordResets::class);
  }
}

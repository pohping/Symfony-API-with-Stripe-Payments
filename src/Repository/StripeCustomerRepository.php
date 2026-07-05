<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\StripeCustomer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StripeCustomer>
 *
 * @method StripeCustomer|null find($id, $lockMode = null, $lockVersion = null)
 * @method StripeCustomer|null findOneBy(array $criteria, array $orderBy = null)
 * @method StripeCustomer[]    findAll()
 * @method StripeCustomer[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class StripeCustomerRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, StripeCustomer::class);
  }
}

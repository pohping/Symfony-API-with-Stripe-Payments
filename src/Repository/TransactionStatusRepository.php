<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TransactionStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TransactionStatus>
 *
 * @method TransactionStatus|null find($id, $lockMode = null, $lockVersion = null)
 * @method TransactionStatus|null findOneBy(array $criteria, array $orderBy = null)
 * @method TransactionStatus[]    findAll()
 * @method TransactionStatus[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TransactionStatusRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, TransactionStatus::class);
  }

  public function add(TransactionStatus $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(TransactionStatus $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }
}

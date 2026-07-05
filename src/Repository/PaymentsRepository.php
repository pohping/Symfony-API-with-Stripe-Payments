<?php

namespace App\Repository;

use App\Entity\Orders;
use App\Entity\Payments;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Payments>
 *
 * @method Payments|null find($id, $lockMode = null, $lockVersion = null)
 * @method Payments|null findOneBy(array $criteria, array $orderBy = null)
 * @method Payments[]    findAll()
 * @method Payments[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class PaymentsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, Payments::class);
  }

  public function add(Payments $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(Payments $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function findLatestPaymentByOrder(Orders $order): ?Payments
  {
    return $this->createQueryBuilder('p')
      ->join('p.order', 'o', 'WITH', 'p.order = :order')
      ->orderBy('p.createdAt', 'DESC')
      ->setParameter('order', $order)
      ->setMaxResults(1)
      ->getQuery()
      ->getOneOrNullResult();
  }
}

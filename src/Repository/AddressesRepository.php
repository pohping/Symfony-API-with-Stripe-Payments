<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Addresses;
use App\Entity\Users;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Addresses>
 *
 * @method Addresses|null find($id, $lockMode = null, $lockVersion = null)
 * @method Addresses|null findOneBy(array $criteria, array $orderBy = null)
 * @method Addresses[] findAll()
 * @method Addresses[] findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class AddressesRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, Addresses::class);
  }

  public function findByUser(Users $user): array
  {
    return $this->createQueryBuilder('a')
      ->where('a.user = :user')
      ->setParameter('user', $user)
      ->orderBy('a.isDefault', 'DESC')
      ->addOrderBy('a.createdAt', 'DESC')
      ->getQuery()
      ->getResult();
  }

  public function findDefaultByUser(Users $user): ?Addresses
  {
    return $this->createQueryBuilder('a')
      ->where('a.user = :user')
      ->andWhere('a.isDefault = true')
      ->setParameter('user', $user)
      ->getQuery()
      ->getOneOrNullResult();
  }

  public function hasDefaultAddress(Users $user): bool
  {
    return (bool) $this->createQueryBuilder('a')
      ->select('COUNT(a.id)')
      ->where('a.user = :user')
      ->andWhere('a.isDefault = true')
      ->setParameter('user', $user)
      ->getQuery()
      ->getSingleScalarResult();
  }

  public function uncheckOtherDefaultAddresses(Users $user, Addresses $currentAddress): void
  {
    $this->createQueryBuilder('a')
      ->update()
      ->set('a.isDefault', ':isDefault')
      ->setParameter('isDefault', false, Types::BOOLEAN)
      ->where('a.user = :user')
      ->andWhere('a != :currentAddress')
      ->setParameter('user', $user)
      ->setParameter('currentAddress', $currentAddress)
      ->getQuery()
      ->execute();
  }

  public function add(Addresses $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(Addresses $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }
}

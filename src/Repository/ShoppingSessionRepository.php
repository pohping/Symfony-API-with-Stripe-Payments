<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\CartItems;
use App\Entity\ShoppingSession;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShoppingSession>
 *
 * @method ShoppingSession|null find($id, $lockMode = null, $lockVersion = null)
 * @method ShoppingSession|null findOneBy(array $criteria, array $orderBy = null)
 * @method ShoppingSession[]    findAll()
 * @method ShoppingSession[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ShoppingSessionRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, ShoppingSession::class);
  }

  public function add(ShoppingSession $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  // public func

  public function addOrUpdateItemIfExists(CartItems $cartItem)
  {
    $em = $this->getEntityManager();
    $metadata = $em->getClassMetadata(CartItems::class);

    // $query = "
    //   INSERT INTO cart_items (product_id,shopping_session_id) VALUES (:product_id,:shopping_session_id)
    //     ON DUPLICATE KEY UPDATE
    //   "

    // dd($metadata->getTableName());
    // $query = "
    //   INSERT INTO {$metadata->getTableName()}
    // "
    // $query = $this->getEntityManager()->createNativeQuery("INSERT INTO cartItems")
    // $qb = $this->createQueryBuilder('s');
    // $qb->update(CartItems::class, 'c');
    // $query = $qb->getQuery();
    // dd($query);

    // return $query->execute();
    // $qb = $this->getEntityManager()->createNamedNativeQuery(`INSERT INTO table`);
  }

  public function remove(ShoppingSession $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  // public function findActive

  //    /**
  //     * @return ShoppingSession[] Returns an array of ShoppingSession objects
  //     */
  //    public function findByExampleField($value): array
  //    {
  //        return $this->createQueryBuilder('s')
  //            ->andWhere('s.exampleField = :val')
  //            ->setParameter('val', $value)
  //            ->orderBy('s.id', 'ASC')
  //            ->setMaxResults(10)
  //            ->getQuery()
  //            ->getResult()
  //        ;
  //    }

  //    public function findOneBySomeField($value): ?ShoppingSession
  //    {
  //        return $this->createQueryBuilder('s')
  //            ->andWhere('s.exampleField = :val')
  //            ->setParameter('val', $value)
  //            ->getQuery()
  //            ->getOneOrNullResult()
  //        ;
  //    }
}

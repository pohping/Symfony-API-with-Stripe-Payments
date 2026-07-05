<?php

namespace App\Repository;

use App\Entity\CartItems;
use App\Entity\Products;
use App\Entity\ShoppingSession;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Query\Parameter;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CartItems>
 *
 * @method CartItems|null find($id, $lockMode = null, $lockVersion = null)
 * @method CartItems|null findOneBy(array $criteria, array $orderBy = null)
 * @method CartItems[]    findAll()
 * @method CartItems[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CartItemsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, CartItems::class);
  }

  public function add(CartItems $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(CartItems $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function findByProductAndShoppingSession(
    Products $product,
    ShoppingSession $shoppingSession
  ) {
    return $this->createQueryBuilder("c")
      ->where("c.product = :product")
      ->andWhere("c.shoppingSession = :shoppingSession")
      ->setParameters(
        new ArrayCollection([
          new Parameter("product", $product),
          new Parameter("shoppingSession", $shoppingSession),
        ])
      )
      ->getQuery()
      ->getOneOrNullResult();
  }
}

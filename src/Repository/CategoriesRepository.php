<?php

namespace App\Repository;

use App\Entity\Categories;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Categories>
 *
 * @method Categories|null find($id, $lockMode = null, $lockVersion = null)
 * @method Categories|null findOneBy(array $criteria, array $orderBy = null)
 * @method Categories[]    findAll()
 * @method Categories[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CategoriesRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, Categories::class);
  }


  public function add(Categories $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(Categories $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function findByApi()
  {
    $qb = $this->createQueryBuilder('c');
    $query = $qb
      ->addCriteria($this->getApiCriteria())
      ->getQuery();

    return $query->getResult();
  }

  public function findByProductKeyword(string $keyword)
  {
    $qb = $this->createQueryBuilder('c');
    // $query = $qb->innerJo
  }

  public function findSubCategories(string $id)
  {
    $rsm = new ResultSetMapping();
    $rsm->addScalarResult('id', 'id', Types::STRING)
      ->addScalarResult('name', 'name', Types::STRING)
      ->addScalarResult('level', 'level', Types::INTEGER)
      ->addScalarResult('slug', 'slug', Types::STRING);

    $query = $this->getEntityManager()->createNativeQuery(
      "
            WITH RECURSIVE cte as (
                SELECT 0 as idx,id, parent_id, name, slug from categories where id = :category_id
                UNION ALL
                SELECT cte.idx + 1,c.id, c.parent_id,c.name, c.slug from categories c
                INNER JOIN cte  
                ON c.id = cte.parent_id
            )
            SELECT row_number() over(order by idx desc) - 1 as level, id, name, slug from cte;;
        ",
      $rsm
    );

    $query->setParameter('category_id', $id, Types::STRING);

    return $query->getResult();
  }

  /**
   * Find full category hierarchy (for nested navigation)
   */
  public function findCategoryHierarchy(?Categories $category = null): array
  {
    $qb = $this->createQueryBuilder('c')
      ->leftJoin('c.children', 'child')
      ->leftJoin('c.parent', 'parent')
      ->addSelect('child', 'parent')
      ->andWhere('c.isActive = true');

    if ($category) {
      $qb->andWhere('c.id = :id OR c.parent = :id')
        ->setParameter('id', $category->getId());
    }

    return $qb->orderBy('c.position', 'ASC')
      ->addOrderBy('c.name', 'ASC')
      ->getQuery()
      ->getResult();
  }
}

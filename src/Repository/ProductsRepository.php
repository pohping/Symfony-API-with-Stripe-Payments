<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Categories;
use App\Entity\Options;
use App\Entity\OptionVariants;
use App\Entity\Products;
use App\Service\QueryBuilderService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\Query\ResultSetMappingBuilder;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class ProductsRepository extends ServiceEntityRepository
{
  public function __construct(
    ManagerRegistry $registry,
    private readonly QueryBuilderService $queryBuilderService,
    private readonly RequestStack $requestStack,
    private NormalizerInterface $normalizer
  ) {
    parent::__construct($registry, Products::class);
  }

  public function search(array &$meta = []): array
  {
    $qb = $this->createQueryBuilder('p');

    // Apply common query criteria
    $qb->addCriteria($this->queryBuilderService->createCriteria());

    // Apply special filters
    $this->applyOverallRatingFilter($qb, $meta);
    $this->applyOptionVariantsFilter($qb, $meta);

    $query = $qb->getQuery();

    // Populate metadata
    $meta = array_merge($meta, $this->getSearchMetadata());

    return $query->getResult();
  }

  private function applyOverallRatingFilter(QueryBuilder $qb, array &$meta): void
  {
    $filters = $this->getRequestFilters();
    $overallRating = $filters['overallRating'] ?? null;

    if (!$overallRating) {
      return;
    }

    $qb->innerJoin('p.reviews', 'r')
      ->groupBy('p.id');

    $expressions = [];
    foreach ($overallRating as $operator => $value) {
      $expressions[] = $qb->expr()->{$operator}($qb->expr()->avg('r.rating'), $value);
    }

    $qb->andHaving(...$expressions);

    unset($filters['overallRating']);
    $this->setRequestFilters($filters);
  }

  private function applyOptionVariantsFilter(QueryBuilder $qb, array &$meta): void
  {
    $filters = $this->getRequestFilters();
    $optionVariants = $filters['optionVariants'] ?? null;

    if (!$optionVariants) {
      return;
    }

    $qb->innerJoin('p.optionVariants', 'ov')
      ->andWhere($qb->expr()->in('ov', ':variants'))
      ->setParameter('variants', explode(',', $optionVariants['in'] ?? ''));

    unset($filters['optionVariants']);
    $this->setRequestFilters($filters);
  }

  private function getSearchMetadata(): array
  {
    return [
      'rating' => $this->getRatingMetadata(),
      'categories' => $this->getCategoriesMetadata(),
      'options' => $this->getOptionsMetadata(),
      'pagination' => $this->getPaginationMetadata(),
    ];
  }

  private function getRatingMetadata(): array
  {
    $rsm = new ResultSetMappingBuilder($this->getEntityManager());
    $rsm->addScalarResult('rating', 'rating', Types::JSON);

    $sql = "WITH cte_products AS (
                    SELECT p.id
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN options o ON c.id = o.category_id %s
                )
                SELECT JSON_ARRAY(
                    JSON_OBJECT('rate', '1', 'count', SUM((SELECT COUNT(*) WHERE r.average_rating BETWEEN 0 AND 1))),
                    JSON_OBJECT('rate', '2', 'count', SUM((SELECT COUNT(*) WHERE r.average_rating BETWEEN 1 AND 2))),
                    JSON_OBJECT('rate', '3', 'count', SUM((SELECT COUNT(*) WHERE r.average_rating BETWEEN 2 AND 3))),
                    JSON_OBJECT('rate', '4', 'count', SUM((SELECT COUNT(*) WHERE r.average_rating BETWEEN 3 AND 4))),
                    JSON_OBJECT('rate', '5', 'count', SUM((SELECT COUNT(*) WHERE r.average_rating = 5)))
                ) as rating
                FROM (
                    SELECT p.id, SUM(r.rating)/COUNT(r.rating) AS average_rating
                    FROM cte_products AS p
                    LEFT JOIN reviews r ON p.id = r.product_id
                    GROUP BY p.id
                ) AS r";

    $query = $this->getEntityManager()->createNativeQuery(
      sprintf($sql, $this->queryBuilderService->createCriteria()),
      $rsm
    );

    $result = $query->getOneOrNullResult();

    return array_values(array_filter($result['rating'] ?? [], fn($v) => $v['count'] > 0));
  }

  private function getCategoriesMetadata(): array
  {
    $rsm = new ResultSetMappingBuilder($this->getEntityManager());
    $rsm->addRootEntityFromClassMetadata(Categories::class, 'c');

    $sql = "SELECT DISTINCT c.*
                FROM categories c
                INNER JOIN (
                    SELECT p.category_id
                    FROM products p
                    LEFT JOIN categories c2 ON p.category_id = c2.id
                    LEFT JOIN options o ON c2.id = o.category_id %s
                ) AS p ON c.id = p.category_id";

    $query = $this->getEntityManager()->createNativeQuery(
      sprintf($sql, $this->queryBuilderService->createCriteria()),
      $rsm
    );

    return $this->normalizer->normalize($query->getResult(), 'json', [
      'groups' => 'user:read',
      'circular_reference_handler' => fn($obj) => $obj->getId(),
      'ignored_attributes' => ['products', 'options', 'thumbnail']
    ]);
  }

  private function getOptionsMetadata(): array
  {
    $rsm = new ResultSetMappingBuilder($this->getEntityManager());
    $rsm->addRootEntityFromClassMetadata(Options::class, 'o');
    $rsm->addJoinedEntityFromClassMetadata(
      OptionVariants::class,
      'ov',
      'o',
      'variants',
      ['id' => 'variant_id', 'name' => 'variant_name']
    );

    $sql = "SELECT DISTINCT o.*, ov.id AS variant_id, ov.name as variant_name
                FROM (
                    SELECT p.id
                    FROM products p
                    LEFT JOIN categories c ON p.category_id = c.id
                    LEFT JOIN options o ON c.id = o.category_id %s
                ) AS p
                INNER JOIN option_variants_products AS ovp ON p.id = ovp.products_id
                INNER JOIN option_variants AS ov ON ovp.option_variants_id = ov.id
                INNER JOIN options AS o ON ov.option_id = o.id";

    $query = $this->getEntityManager()->createNativeQuery(
      sprintf($sql, $this->queryBuilderService->createCriteria()),
      $rsm
    );

    return $this->normalizer->normalize($query->getResult(), 'json', [
      'groups' => 'user:read',
      'circular_reference_handler' => fn($obj) => $obj->getId()
    ]);
  }

  private function getPaginationMetadata(): array
  {
    $rsm = new ResultSetMapping();
    $rsm->addScalarResult('total_items', 'totalItems', Types::SMALLINT);

    $sql = "SELECT COUNT(DISTINCT p.id) AS total_items
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                LEFT JOIN options o ON c.id = o.category_id %s";

    $query = $this->getEntityManager()->createNativeQuery(
      sprintf($sql, $this->queryBuilderService->createCriteria()),
      $rsm
    );

    $totalItems = $query->getSingleScalarResult() ?? 0;

    $pagination = $this->requestStack->getCurrentRequest()?->attributes->get('_api_pagination') ?? [];
    $page = (int)($pagination['number'] ?? 1);
    $size = (int)($pagination['size'] ?? 20);

    return [
      'totalItems' => $totalItems,
      'currentPage' => $page,
      'itemsPerPage' => $size,
      'totalPages' => (int)ceil($totalItems / $size),
    ];
  }

  private function getRequestFilters(): array
  {
    return $this->requestStack->getCurrentRequest()?->attributes->get('_api_filters') ?? [];
  }

  private function setRequestFilters(array $filters): void
  {
    $this->requestStack->getCurrentRequest()?->attributes->set('_api_filters', $filters);
  }
}

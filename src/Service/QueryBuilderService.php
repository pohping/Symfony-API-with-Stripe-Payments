<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Expr\Comparison;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class QueryBuilderService
{
  public function __construct(
    private readonly RequestStack $requestStack,
  ) {}

  public function createCriteria(): Criteria
  {
    $criteria = Criteria::create();
    $request = $this->requestStack->getCurrentRequest();

    if (!$request) {
      return $criteria;
    }

    $attributes = $request->attributes->all();

    foreach ($attributes as $key => $value) {
      match ($key) {
        '_api_filters' => $this->applyFilters($value, $criteria),
        '_api_sorting' => $this->applySorting($value, $criteria),
        '_api_pagination' => $this->applyPagination($value, $criteria),
        default => null,
      };
    }

    return $criteria;
  }

  private function applyFilters(array $filters, Criteria $criteria): void
  {
    foreach ($filters as $field => $conditions) {
      foreach ($conditions as $operator => $value) {
        $criteria->andWhere($this->createExpression($field, $operator, $value));
      }
    }
  }

  private function applySorting(array $sorting, Criteria $criteria): void
  {
    $criteria->orderBy($sorting);
  }

  private function applyPagination(array $pagination, Criteria $criteria): void
  {
    $limit = (int)($pagination['size'] ?? 20);
    $page = (int)($pagination['number'] ?? 1);

    $criteria
      ->setMaxResults($limit)
      ->setFirstResult(max(0, $page - 1) * $limit);
  }

  private function createExpression(string $field, string $operator, mixed $value): Comparison
  {
    return match ($operator) {
      'eq' => new Comparison($field, Comparison::EQ, $value),
      'ne' => new Comparison($field, Comparison::NEQ, $value),
      'lt' => new Comparison($field, Comparison::LT, $value),
      'le' => new Comparison($field, Comparison::LTE, $value),
      'gt' => new Comparison($field, Comparison::GT, $value),
      'ge' => new Comparison($field, Comparison::GTE, $value),
      'like', 'contains' => new Comparison($field, Comparison::CONTAINS, $value),
      'in' => new Comparison($field, Comparison::IN, explode(',', $value)),
      'nin' => new Comparison($field, Comparison::NIN, explode(',', $value)),
      'isnull' => new Comparison($field, Comparison::EQ, null),
      'isnotnull' => new Comparison($field, Comparison::NEQ, null),
      default => throw new BadRequestHttpException("Unknown operator: {$operator}"),
    };
  }
}

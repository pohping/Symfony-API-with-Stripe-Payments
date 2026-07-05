<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Uid\Uuid;

class DashboardStats
{
  #[Groups(['admin:read'])]
  public int $totalOrders;

  #[Groups(['admin:read'])]
  public int $totalVisitors;

  #[Groups(['admin:read'])]
  public float $totalSales;

  #[Groups(['admin:read'])]
  /** @var array<string, float> Date as key, sales as value */
  public array $salesPerMonth;

  #[Groups(['admin:read'])]
  /** @var TopProductStats[] */
  public array $topProducts;

  public function __construct(
    int $totalOrders,
    int $totalVisitors,
    float $totalSales,
    array $salesPerMonth,
    array $topProducts
  ) {
    $this->totalOrders = $totalOrders;
    $this->totalVisitors = $totalVisitors;
    $this->totalSales = $totalSales;
    $this->salesPerMonth = $salesPerMonth;
    $this->topProducts = $topProducts;
  }

  public function getId(): Uuid
  {
    return Uuid::v4();
  }

  public function getTotalOrders(): int
  {
    return $this->totalOrders;
  }
  public function getTotalVisitors(): int
  {
    return $this->totalVisitors;
  }
  /** @return array<string, float> */
  public function getSalesPerMonth(): array
  {
    return $this->salesPerMonth;
  }
  public function getTotalSales(): float
  {
    return $this->totalSales;
  }

  /** @return TopProductStats[] */
  public function getTopProducts(): array
  {
    return $this->topProducts;
  }
}

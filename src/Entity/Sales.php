<?php

namespace App\Entity;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Uid\Uuid;

class Sales
{
  #[Groups(['user:read'])]
  private string $id;

  #[Groups(['user:read'])]
  private string $month;

  #[Groups(['user:read'])]
  private float $totalSales;

  public function __construct(string $month, float $totalSales)
  {
    $this->id = Uuid::v4();
    $this->month = $month;
    $this->totalSales = $totalSales;
  }

  public function getId(): string
  {
    return $this->id;
  }

  public function getMonth(): string
  {
    return $this->month;
  }

  public function getTotalSales(): float
  {
    return $this->totalSales;
  }
}

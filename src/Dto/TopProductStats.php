<?php

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Uid\Uuid;

class TopProductStats
{
  #[Groups(['admin:read'])]
  public string $name;

  #[Groups(['admin:read'])]
  public float $price;

  #[Groups(['admin:read'])]
  public int $quantitySold;

  #[Groups(['admin:read'])]
  public float $totalSales;

  public function __construct(string $name, float $price, int $quantitySold, float $totalSales)
  {
    $this->name = $name;
    $this->price = $price;
    $this->quantitySold = $quantitySold;
    $this->totalSales = $totalSales;
  }

  public function getId(): Uuid
  {
    return Uuid::v4();
  }

  public function getName()
  {
    return $this->name;
  }

  public function getPrice(): float
  {
    return $this->price;
  }

  public function getQuantitySold(): int
  {
    return $this->quantitySold;
  }

  public function getTotalSales(): float

  {
    return $this->totalSales;
  }
}

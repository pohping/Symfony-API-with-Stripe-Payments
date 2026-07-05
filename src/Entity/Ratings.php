<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RatingsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RatingsRepository::class)]
class Ratings
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;

  #[ORM\Column(type: Types::SMALLINT)]
  private ?int $rating = null;

  #[ORM\ManyToOne(inversedBy: 'ratings')]
  #[ORM\JoinColumn(nullable: false)]
  private ?Products $product = null;

  #[ORM\ManyToOne(inversedBy: 'ratings')]
  #[ORM\JoinColumn(nullable: false)]
  private ?Users $customer = null;


  public function getId(): ?int
  {
    return $this->id;
  }

  public function getRating(): ?int
  {
    return $this->rating;
  }

  public function setRating(int $rating): static
  {
    $this->rating = $rating;

    return $this;
  }

  public function getProduct(): ?Products
  {
    return $this->product;
  }

  public function setProduct(?Products $product): static
  {
    $this->product = $product;

    return $this;
  }

  public function getCustomer(): ?Users
  {
    return $this->customer;
  }

  public function setCustomer(?Users $customer): static
  {
    $this->customer = $customer;

    return $this;
  }
}

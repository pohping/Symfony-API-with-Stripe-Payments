<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProductSpecificationsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ProductSpecificationsRepository::class)]
class ProductSpecifications
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups(['user:read'])]
  private ?int $id = null;

  #[ORM\ManyToOne(inversedBy: 'specifications')]
  #[ORM\JoinColumn(nullable: false)]
  private ?Products $product = null;

  #[ORM\ManyToOne]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups('user:read')]
  private ?ProductAttributes $attribute = null;

  #[ORM\Column(type: Types::SMALLINT)]
  private ?int $number = null;

  #[ORM\Column(length: 255)]
  #[Groups(['user:read'])]
  private ?string $value = null;

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getProduct(): ?Products
  {
    return $this->product;
  }

  public function setProduct(?Products $product): self
  {
    $this->product = $product;

    return $this;
  }

  public function getAttribute(): ?ProductAttributes
  {
    return $this->attribute;
  }

  public function setAttribute(?ProductAttributes $attribute): self
  {
    $this->attribute = $attribute;

    return $this;
  }

  public function getNumber(): ?int
  {
    return $this->number;
  }

  public function setNumber(int $number): self
  {
    $this->number = $number;

    return $this;
  }

  public function getValue(): ?string
  {
    return $this->value;
  }

  public function setValue(string $value): self
  {
    $this->value = $value;

    return $this;
  }
}

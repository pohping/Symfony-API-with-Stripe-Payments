<?php

namespace App\Entity;

use App\Repository\OverviewsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: OverviewsRepository::class)]
class Overviews
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups(['user:read'])]
  private ?int $id = null;

  #[ORM\ManyToOne(inversedBy: 'overviews')]
  #[ORM\JoinColumn(nullable: false)]
  private ?Products $product = null;

  #[ORM\Column(length: 255)]
  #[Groups(['user:read'])]
  private ?string $value = null;

  #[ORM\ManyToOne]
  #[Groups(['user:read'])]
  private ?ProductAttributes $attribute = null;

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

  public function getValue(): ?string
  {
    return $this->value;
  }

  public function setValue(string $value): self
  {
    $this->value = $value;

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
}

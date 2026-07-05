<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ProductAttributesRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ProductAttributesRepository::class)]
class ProductAttributes
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups(['user:read'])]
  private ?int $id = null;

  #[ORM\Column(length: 255)]
  #[Groups(['user:read'])]
  private ?string $name = null;

  #[ORM\ManyToOne]
  #[ORM\JoinColumn(nullable: false)]
  private ?Categories $category = null;

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getName(): ?string
  {
    return $this->name;
  }

  public function setName(string $name): self
  {
    $this->name = $name;

    return $this;
  }

  public function getCategory(): ?Categories
  {
    return $this->category;
  }

  public function setCategory(?Categories $category): self
  {
    $this->category = $category;

    return $this;
  }
}

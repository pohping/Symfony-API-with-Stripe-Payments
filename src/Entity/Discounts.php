<?php

namespace App\Entity;

use App\Repository\DiscountsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: DiscountsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Discounts
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups(['user:read'])]
  private ?int $id = null;

  #[ORM\Column(type: 'decimal', precision: 5, scale: 2)]
  #[Groups(['user:read'])]
  private ?string $discountPercent = null;

  #[ORM\Column]
  private ?bool $active = null;

  #[ORM\OneToOne(mappedBy: 'discount', cascade: ['persist', 'remove'])]
  private ?Products $product = null;

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getDiscountPercent(): ?string
  {
    return $this->discountPercent;
  }

  public function setDiscountPerent(string $discountPercent): self
  {
    $this->discountPercent = $discountPercent;

    return $this;
  }

  public function isActive(): ?bool
  {
    return $this->active;
  }

  public function setActive(bool $active): self
  {
    $this->active = $active;

    return $this;
  }

  public function getProduct(): ?Products
  {
    return $this->product;
  }

  public function setProduct(?Products $product): self
  {
    // unset the owning side of the relation if necessary
    if ($product === null && $this->product !== null) {
      $this->product->setDiscount(null);
    }

    // set the owning side of the relation if necessary
    if ($product !== null && $product->getDiscount() !== $this) {
      $product->setDiscount($this);
    }

    $this->product = $product;

    return $this;
  }
}

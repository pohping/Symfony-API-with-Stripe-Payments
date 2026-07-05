<?php

namespace App\Entity;

use App\Repository\CartItemsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: CartItemsRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[
  ORM\UniqueConstraint(
    name: 'cart_item_unique_idx',
    columns: ['product_id', 'shopping_session_id']
  )
]
class CartItems
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups(['user:read'])]
  private ?int $id = null;

  #[ORM\ManyToOne(targetEntity: Products::class)]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read', 'user:write'])]
  private ?Products $product = null;

  #[ORM\Column(type: 'smallint')]
  #[Groups(['user:read', 'user:write'])]
  private int $quantity = 1;

  #[
    ORM\ManyToOne(
      targetEntity: ShoppingSession::class,
      inversedBy: 'cartItems',
      cascade: ['persist']
    )
  ]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read'])]
  private ?ShoppingSession $shoppingSession = null;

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

  public function getQuantity(): ?int
  {
    return $this->quantity;
  }

  public function setQuantity(int $quantity): self
  {
    $this->quantity = max(1, $quantity); // Prevent zero or negative quantity
    return $this;
  }

  public function addQuantity(int $quantity): self
  {
    $this->quantity += $quantity;
    if ($this->quantity < 1) {
      $this->quantity = 1;
    }
    return $this;
  }

  public function getShoppingSession(): ?ShoppingSession
  {
    return $this->shoppingSession;
  }

  public function setShoppingSession(?ShoppingSession $shoppingSession): self
  {
    $this->shoppingSession = $shoppingSession;
    return $this;
  }


  // Business Logic Methods
  public function isStockSufficient()
  {
    return $this->product !== null && $this->product->getStock() >= $this->quantity;
  }


  public function getSumPrice(): ?float
  {
    return ($this->product?->getDiscountedPrice() ?? 0.0) * $this->quantity;
  }

  public function isOwner(?Users $user): bool
  {
    return $this->shoppingSession?->getUser() === $user;
  }

  /**
   * Check if this cart item belongs to the given session
   */
  public function belongsToSession(ShoppingSession $session): bool
  {
    return $this->shoppingSession === $session;
  }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ShoppingSessionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\HasLifecycleCallbacks]
#[ORM\Entity(repositoryClass: ShoppingSessionRepository::class)]
class ShoppingSession
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups('user:read')]
  private ?int $id = null;

  #[ORM\OneToOne(inversedBy: 'shoppingSession', cascade: ['persist'])]
  #[ORM\JoinColumn(nullable: true)]
  #[Groups(['user:read'])]
  private ?Users $user = null;

  #[
    ORM\OneToMany(
      mappedBy: 'shoppingSession',
      targetEntity: CartItems::class,
      orphanRemoval: true,
      cascade: ['persist', 'remove']
    )
  ]
  #[ORM\JoinColumn(onDelete: null)]
  #[Groups('user:read')]
  private Collection $cartItems;

  #[ORM\Column(length: 255, unique: true, nullable: true)]
  private ?string $token = null;

  #[ORM\OneToOne(targetEntity: Payments::class)]
  private ?Payments $payment = null;

  public function __construct()
  {
    $this->cartItems = new ArrayCollection();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getUser(): ?Users
  {
    return $this->user;
  }

  public function setUser(?Users $user): self
  {
    $this->user = $user;
    return $this;
  }

  /**
   * @return Collection<int, CartItems>
   */
  public function getCartItems(): Collection
  {
    return $this->cartItems;
  }

  public function addCartItem(CartItems $cartItem): self
  {
    if (!$this->cartItems->contains($cartItem)) {
      $this->cartItems->add($cartItem);
      $cartItem->setShoppingSession($this);
    }
    return $this;
  }

  public function removeCartItem(CartItems $cartItem): self
  {
    if ($this->cartItems->removeElement($cartItem)) {
      if ($cartItem->getShoppingSession() === $this) {
        $cartItem->setShoppingSession(null);
      }
    }
    return $this;
  }

  /**
   * Add new item or increase quantity if product already exists
   */
  public function addOrUpdateCartItem(CartItems $newCartItem): self
  {
    $product = $newCartItem->getProduct();

    /** @var CartItems|null $existingItem */
    $existingItem = $this->cartItems
      ->filter(fn(CartItems $item) => $item->getProduct() === $product)
      ->first();

    if ($existingItem) {
      $existingItem->addQuantity($newCartItem->getQuantity());
    } else {
      $this->addCartItem($newCartItem);
    }

    // Prevent exceeding stock
    if ($existingItem && $existingItem->getQuantity() > $product->getStock()) {
      $existingItem->setQuantity($product->getStock());
    }

    return $this;
  }

  public function getSubTotal(): float
  {
    return array_reduce(
      $this->cartItems->toArray(),
      fn(float $carry, CartItems $item): float =>
      $carry + ($item->getProduct()?->getDiscountedPrice() ?? 0.0) * $item->getQuantity(),
      0.0
    );
  }

  public function getTotal(): float
  {
    return $this->getSubTotal() + $this->getEstimatedShippingFee();
  }

  public function getEstimatedShippingFee(): float
  {
    // TODO: Implement real logic based on weight, address, etc.
    return count($this->cartItems) * 5.0; // placeholder
  }

  public function getToken(): ?string
  {
    return $this->token;
  }

  public function setToken(?string $token): self
  {
    $this->token = $token;
    return $this;
  }

  public function getPayment(): ?Payments
  {
    return $this->payment;
  }

  public function setPayment(?Payments $payment): self
  {
    $this->payment = $payment;
    return $this;
  }

  public function clear(): void
  {
    foreach ($this->cartItems as $item) {
      $this->removeCartItem($item);
    }
  }
}

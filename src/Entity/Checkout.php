<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class Checkout
{
  #[ORM\OneToMany(targetEntity: CartItems::class)]
  private ?Collection $cartItems;

  #[ORM\ManyToOne(targetEntity: Addresses::class)]
  private ?Addresses $address;

  public function __construct()
  {
    $this->cartItems = new ArrayCollection();
  }

  public function getCartItems()
  {
    return $this->cartItems;
  }

  public function addCartItem(CartItems $cartItem): self
  {
    if (!$this->cartItems->contains($cartItem)) {
      $this->cartItems[] = $cartItem;
      // $cartItem->setCart($this);
    }

    return $this;
  }

  public function getAddress()
  {
    return $this->address;
  }

  public function setAddress(Addresses $address)
  {
    $this->address = $address;

    return $this;
  }
}

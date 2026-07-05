<?php

namespace App\Entity;

use App\Repository\OrderItemsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: OrderItemsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class OrderItems
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups(['user:read'])]
  private ?int $id = null;

  #[ORM\ManyToOne(targetEntity: Products::class)]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read'])]
  private ?Products $product = null;

  #[ORM\Column(type: 'smallint')]
  #[Groups(['user:read'])]
  private ?int $quantity = null;

  #[ORM\ManyToOne(targetEntity: Orders::class, inversedBy: 'items')]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read'])]
  private ?Orders $order = null;

  #[ORM\OneToOne(cascade: ['persist', 'remove'])]
  #[Groups(['user:read'])]
  private ?ReviewTickets $reviewTicket = null;


  #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
  #[Groups(['user:read'])]
  private ?string $unitPrice = '0.00';

  #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
  private string $subtotal = '0.00';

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
    $this->quantity = $quantity;

    return $this;
  }



  public function getOrder(): ?Orders
  {
    return $this->order;
  }

  public function setOrder(?Orders $order): self
  {
    $this->order = $order;

    return $this;
  }

  public function getReviewTicket(): ?ReviewTickets
  {
    return $this->reviewTicket;
  }

  public function setReviewTicket(?ReviewTickets $reviewTicket): static
  {
    $this->reviewTicket = $reviewTicket;

    return $this;
  }

  public function getUnitPrice(): ?string
  {
    return $this->unitPrice;
  }

  public function setUnitPrice(string $unitPrice): self
  {
    $this->unitPrice = $unitPrice;

    return $this;
  }

  public function getSubtotal(): string
  {
    return $this->subtotal;
  }

  public function recalculateSubtotal(): void
  {
    $this->subtotal = bcmul((string)$this->quantity, $this->unitPrice, 2);
  }
}

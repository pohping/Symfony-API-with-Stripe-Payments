<?php

namespace App\Entity;

use App\Repository\OrdersRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: OrdersRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Orders
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups(['user:read'])]
  private ?int $id = null;


  #[ORM\ManyToOne(targetEntity: Users::class, inversedBy: 'orders')]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read', 'user:write'])]
  private ?Users $customer = null;

  #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
  #[Groups(['user:read', 'user:write'])]
  private ?string $total = null;

  #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
  #[Groups(['user:read', 'user:write'])]
  private ?string $subTotal = null;

  #[ORM\Column(type: 'decimal', precision: 10, scale: 2, nullable: true)]
  #[Groups(['user:read', 'user:write'])]
  private ?string $shippingFee = null;


  #[ORM\ManyToOne(targetEntity: Addresses::class, cascade: ['persist'])]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read', 'user:write'])]
  private ?Addresses $shippingAddress = null;

  #[
    ORM\OneToMany(
      mappedBy: 'order',
      targetEntity: OrderItems::class,
      orphanRemoval: true,
      cascade: ['persist', 'remove']
    )
  ]
  #[Groups(['user:read'])]
  private ?Collection $items;

  #[ORM\OneToOne(inversedBy: 'order', cascade: ['persist', 'remove'])]
  #[Groups(['user:read'])]
  private ?Payments $payment = null;

  #[ORM\Column(type: 'string', length: 36, enumType: OrderStatus::class)]
  #[Groups(['order:read', 'admin:read', 'admin:write'])]
  private OrderStatus $status = OrderStatus::CHECKOUT;

  #[ORM\OneToMany(mappedBy: 'order', targetEntity: ReviewRequest::class)]
  private Collection $reviewRequests;

  #[ORM\OneToMany(mappedBy: 'order', targetEntity: Transactions::class)]
  private Collection $transactions;

  public function __construct()
  {
    $this->items = new ArrayCollection();
    $this->reviewRequests = new ArrayCollection();
    $this->transactions = new ArrayCollection();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getCustomer(): ?Users
  {
    return $this->customer;
  }

  public function setCustomer(?Users $customer): self
  {
    $this->customer = $customer;

    return $this;
  }

  public function getTotal(): ?string
  {
    return $this->total;
  }

  public function setTotal(string $total): self
  {
    $this->total = $total;

    return $this;
  }

  public function getShippingAddress(): ?Addresses
  {
    return $this->shippingAddress;
  }

  public function setShippingAddress(?Addresses $shippingAddress): self
  {
    $this->shippingAddress = $shippingAddress;

    return $this;
  }

  /**
   * @return Collection<int, OrderItems>
   */
  public function getItems(): Collection
  {
    return $this->items;
  }

  public function addItem(OrderItems $item): self
  {
    if (!$this->items->contains($item)) {
      $this->items[] = $item;
      $item->setOrder($this);
    }

    return $this;
  }

  public function removeItem(OrderItems $item): self
  {
    if ($this->items->removeElement($item)) {
      // set the owning side to null (unless already changed)
      if ($item->getOrder() === $this) {
        $item->setOrder(null);
      }
    }

    return $this;
  }

  public function getPayment(): ?Payments
  {
    return $this->payment;
  }

  public function setPayment(?Payments $payment): static
  {
    $this->payment = $payment;

    return $this;
  }

  public function getStatus(): OrderStatus
  {
    return $this->status;
  }

  public function setStatus(OrderStatus $status): self
  {
    $this->status = $status;
    return $this;
  }

  public function getSubtotal(): ?float
  {
    return $this->subTotal;
  }

  public function setSubtotal(float $subTotal): static
  {
    $this->subTotal = $subTotal;

    return $this;
  }

  public function getShippingFee(): ?float
  {
    return $this->shippingFee;
  }

  public function setShippingFee(float $shippingFee): static
  {
    $this->shippingFee = $shippingFee;

    return $this;
  }

  public function getReviewRequests(): Collection
  {
    return $this->reviewRequests;
  }

  public function addReviewRequest(ReviewRequest $reviewRequest): self
  {
    if (!$this->reviewRequests->contains($reviewRequest)) {
      $this->reviewRequests->add($reviewRequest);
      $reviewRequest->setOrder($this);
    }
    return $this;
  }

  public function getTransactions(): Collection
  {
    return $this->transactions;
  }

  public function addTransaction(Transactions $transaction): self
  {
    if (!$this->transactions->contains($transaction)) {
      $this->transactions->add($transaction);
      $transaction->setOrder($this);
    }
    return $this;
  }

  // Helper methods
  public function isPaid(): bool
  {
    return $this->status->isPaid();
  }

  public function isFinal(): bool
  {
    return $this->status->isFinal();
  }

  public function calculateTotal(): void
  {
    $total = '0.00';
    foreach ($this->items as $item) {
      $total = bcadd($total, $item->getSubtotal(), 2);
    }
    $this->total = $total;
  }
}

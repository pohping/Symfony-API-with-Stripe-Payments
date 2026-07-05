<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PaymentsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PaymentsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Payments
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups('user:read')]
  private ?int $id = null;

  #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
  #[Groups('user:read')]
  private string $amount = '0.00';

  #[ORM\Column(length: 60, enumType: PaymentStatus::class)]
  #[Groups(['user:read', 'order:read', 'admin:write'])]
  private PaymentStatus $status = PaymentStatus::REQUIRES_PAYMENT_METHOD;

  #[ORM\OneToOne(mappedBy: 'payment', cascade: ['persist', 'remove'])]
  #[ORM\JoinColumn(nullable: true)]
  #[Groups(['user:read'])]
  private ?Orders $order = null;

  #[ORM\Column(length: 180, nullable: true)]
  #[Groups('user:read', 'admin:read')]
  private ?string $providerKey = null;

  #[ORM\ManyToOne(targetEntity: CreditCards::class)]
  #[Groups(['user:read', 'user:write'])]
  private ?CreditCards $card = null;

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getAmount(): ?string
  {
    return $this->amount;
  }

  public function setAmount(string $amount): self
  {
    $this->amount = $amount;

    return $this;
  }


  public function getStatus(): PaymentStatus
  {
    return $this->status;
  }

  public function setStatus(PaymentStatus $status): self
  {
    $this->status = $status;

    return $this;
  }


  public function getOrder(): ?Orders
  {
    return $this->order;
  }

  public function setOrder(?Orders $order): static
  {
    // unset the owning side of the relation if necessary
    if ($order === null && $this->order !== null) {
      $this->order->setPayment(null);
    }

    // set the owning side of the relation if necessary
    if ($order !== null && $order->getPayment() !== $this) {
      $order->setPayment($this);
    }

    $this->order = $order;

    return $this;
  }

  public function getProviderKey(): ?string
  {
    return $this->providerKey;
  }

  public function setProviderKey(?string $providerKey): static
  {
    $this->providerKey = $providerKey;

    return $this;
  }

  public function getCard(): ?CreditCards
  {
    return $this->card;
  }

  public function setCard(?CreditCards $card): static
  {
    $this->card = $card;

    return $this;
  }

  // Helper methods
  public function isSuccessful(): bool
  {
    return $this->status->isCompleted();
  }

  public function isFailed(): bool
  {
    return $this->status->isFailed();
  }
}

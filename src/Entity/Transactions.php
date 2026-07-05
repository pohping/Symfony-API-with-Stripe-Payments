<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TransactionsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: TransactionsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Transactions
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups(['user:read', 'order:read'])]
  private ?int $id = null;

  #[ORM\ManyToOne(targetEntity: Users::class)]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read', 'admin:read'])]
  private ?Users $user = null;

  #[ORM\ManyToOne(targetEntity: Orders::class)]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read', 'order:read'])]
  private ?Orders $order = null;

  #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
  #[Groups(['user:read', 'order:read'])]
  private string $amount = '0.00';

  #[ORM\Column(enumType: TransactionStatus::class)]
  #[Groups(['user:read', 'order:read'])]
  private TransactionStatus $status = TransactionStatus::PENDING;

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

  public function getOrder(): ?Orders
  {
    return $this->order;
  }

  public function setOrder(?Orders $order): self
  {
    $this->order = $order;

    return $this;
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

  public function getStatus(): ?TransactionStatus
  {
    return $this->status;
  }

  public function setStatus(?TransactionStatus $status): self
  {
    $this->status = $status;

    return $this;
  }

  // Helper methods
  public function isSuccessful(): bool
  {
    return $this->status?->isSuccessful();
  }

  public function isPending(): bool
  {
    return $this->status?->isPending();
  }
}

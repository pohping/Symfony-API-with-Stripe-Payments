<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ReviewRequestRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReviewRequestRepository::class)]
#[ORM\HasLifecycleCallbacks]
class ReviewRequest
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  private ?int $id = null;

  #[ORM\ManyToOne(targetEntity: Products::class)]
  #[ORM\JoinColumn(nullable: false)]
  private ?Products $product = null;

  #[ORM\ManyToOne(targetEntity: Orders::class)]
  #[ORM\JoinColumn(nullable: false)]
  private ?Orders $order = null;

  #[ORM\ManyToOne(targetEntity: Users::class)]
  #[ORM\JoinColumn(nullable: false)]
  private ?Users $user = null;

  #[ORM\Column(type: 'datetime_immutable')]
  private \DateTimeImmutable $expiresAt;

  #[ORM\Column(type: 'datetime_immutable', nullable: true)]
  private ?\DateTimeImmutable $reviewedAt = null;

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

  public function setOrder(Orders $order): self
  {
    $this->order = $order;
    return $this;
  }


  public function getExpiredAt(): ?\DateTimeImmutable
  {
    return $this->expiresAt;
  }

  public function setExpiredAt(\DateTimeImmutable $expiresAt): self
  {
    $this->expiresAt = $expiresAt;

    return $this;
  }

  public function markAsReviewed(): void
  {
    $this->reviewedAt = new \DateTimeImmutable();
  }

  public function isExpired(): bool
  {
    return $this->expiresAt < new \DateTimeImmutable();
  }

  public function isStillValid(): bool
  {
    return !$this->isExpired() && $this->reviewedAt === null;
  }
}

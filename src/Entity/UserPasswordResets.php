<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UserPasswordResetsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserPasswordResetsRepository::class)]
class UserPasswordResets
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;

  #[ORM\ManyToOne(inversedBy: 'passwordReset')]
  #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
  private ?Users $user = null;

  #[ORM\Column(length: 128, nullable: true, unique: true)]
  private ?string $token = null;

  #[ORM\Column(type: 'datetime_immutable')]
  private ?\DateTimeImmutable $requestedAt = null;

  #[ORM\Column(length: 32)]
  private ?string $otp = null;

  #[ORM\Column(type: 'datetime_immutable', nullable: true)]
  private ?\DateTimeImmutable $usedAt = null;

  public function __construct()
  {
    $this->requestedAt = new \DateTimeImmutable();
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

  public function getToken(): ?string
  {
    return $this->token;
  }

  public function setToken(string $token): self
  {
    $this->token = $token;

    return $this;
  }

  public function getOtp(): ?string
  {
    return $this->otp;
  }

  public function setOtp(string $otp): self
  {
    $this->otp = $otp;

    return $this;
  }

  public function setRequestedAt(\DateTimeImmutable $requestedAt): self
  {
    $this->requestedAt  = $requestedAt;
    return $this;
  }

  public function getUsedAt(): ?\DateTimeImmutable
  {
    return $this->usedAt;
  }

  public function markAsUsed(): void
  {
    $this->usedAt = new \DateTimeImmutable();
  }

  // Validation methods
  public function isExpired(): bool
  {
    $expiryTime = $this->requestedAt->modify('+5 minutes');
    return $expiryTime < new \DateTimeImmutable();
  }

  public function isReRequestAllowed(): bool
  {
    $cooldownTime = $this->requestedAt->modify('+1 minute');
    return $cooldownTime < new \DateTimeImmutable();
  }

  public function isValid(): bool
  {
    return !$this->isExpired() && $this->usedAt === null;
  }
}

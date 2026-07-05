<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RefreshTokenRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RefreshTokenRepository::class)]
class RefreshToken
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  private ?string $id = null;

  #[ORM\Column(type: 'string', length: 128, unique: true)]
  private ?string $hashedToken = null;

  #[ORM\ManyToOne(targetEntity: Users::class, inversedBy: 'refreshTokens')]
  #[ORM\JoinColumn(nullable: false, onDelete: 'CASACDE')]
  private ?Users $user = null;

  #[ORM\Column(type: 'datetime_immutable')]
  private \DateTimeImmutable $expiryAt;

  public function __construct(Users $user, string $hashedToken, \DateTimeImmutable $expiryAt)
  {
    $this->user = $user;
    $this->hashedToken = $hashedToken;
    $this->expiryAt = $expiryAt;
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getHashedToken(): ?string
  {
    return $this->hashedToken;
  }

  public function setHashedToken(string $hashedToken): self
  {
    $this->hashedToken = $hashedToken;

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

  public function getExpiryAt(): ?\DateTimeImmutable
  {
    return $this->expiryAt;
  }

  public function setExpiryAt(\DateTimeImmutable $expiryAt): self
  {
    $this->expiryAt = $expiryAt;

    return $this;
  }

  public function isExpired(): bool
  {
    return $this->expiryAt < new \DateTimeImmutable();
  }

  public function getRemainingLifetime(): int
  {
    $now = new \DateTimeImmutable();
    return $this->expiryAt > $now
      ? $this->expiryAt->getTimestamp() - $now->getTimestamp()
      : 0;
  }
}

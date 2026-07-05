<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PasswordChangeRequestRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PasswordChangeRequestRepository::class)]
class PasswordChangeRequest
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;

  #[ORM\Column(length: 180)]
  private ?string $oneTimePassword = null;

  #[ORM\OneToOne(cascade: ['persist', 'remove'])]
  #[ORM\JoinColumn(nullable: false)]
  private ?Users $user = null;

  #[ORM\Column]
  private ?\DateTimeImmutable $createdAt = null;

  #[ORM\Column(length: 255)]
  private ?string $newPassword = null;

  #[ORM\Column(nullable: true)]
  private ?\DateTimeImmutable $usedAt = null;

  public function __construct()
  {
    $this->createdAt = new \DateTimeImmutable();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getOneTimePassword(): ?string
  {
    return $this->oneTimePassword;
  }

  public function setOneTimePassword(string $oneTimePassword): static
  {
    $this->oneTimePassword = $oneTimePassword;

    return $this;
  }

  public function getUser(): ?Users
  {
    return $this->user;
  }

  public function setUser(Users $user): static
  {
    $this->user = $user;

    return $this;
  }

  public function getCreatedAt(): ?\DateTimeImmutable
  {
    return $this->createdAt;
  }

  public function setCreatedAt(\DateTimeImmutable $createdAt): static
  {
    $this->createdAt = $createdAt;

    return $this;
  }

  public function getNewPassword(): ?string
  {
    return $this->newPassword;
  }

  public function setNewPassword(string $newPassword): static
  {
    $this->newPassword = $newPassword;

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

  public function isExpired(): bool
  {
    $expiryTime = $this->createdAt->modify('+5 minutes');
    return $expiryTime < new \DateTimeImmutable();
  }

  public function isValid(): bool
  {
    return !$this->isExpired() && $this->usedAt === null;
  }
}

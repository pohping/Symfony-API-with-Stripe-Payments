<?php

namespace App\Entity;

use App\Repository\EmailChangeRequestRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EmailChangeRequestRepository::class)]
class EmailChangeRequest
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;

  #[ORM\Column(length: 180)]
  private ?string $newEmail = null;

  #[ORM\Column]
  private ?\DateTimeImmutable $createdAt = null;

  #[ORM\ManyToOne]
  #[ORM\JoinColumn(nullable: false)]
  private ?Users $user = null;

  #[ORM\Column(length: 180)]
  private ?string $oneTimePassword = null;

  public function __construct()
  {
    $this->createdAt = new \DateTimeImmutable();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getNewEmail(): ?string
  {
    return $this->newEmail;
  }

  public function setNewEmail(string $newEmail): static
  {
    $this->newEmail = $newEmail;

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

  public function getUser(): ?Users
  {
    return $this->user;
  }

  public function setUser(?Users $user): static
  {
    $this->user = $user;

    return $this;
  }

  public function isExpired()
  {
    return $this->createdAt->modify('+5 minutes') > new \DateTimeImmutable();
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
}

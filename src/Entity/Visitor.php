<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\VisitorRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: VisitorRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Visitor
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups((['admin:read']))]
  private ?int $id = null;

  #[ORM\Column(length: 45)]
  #[Groups(['admin:read'])]
  private ?string $ip = null;

  #[ORM\Column]
  #[Groups(['admin:read'])]
  private ?\DateTimeImmutable $visitedAt = null;

  #[ORM\Column(length: 255, nullable: true)]
  #[Groups(['admin:read'])]
  private ?string $userAgent = null;

  #[ORM\Column(length: 100, nullable: true)]
  #[Groups(['admin:read'])]
  private ?string $referrer = null;

  #[ORM\Column(length: 100, nullable: true)]
  #[Groups(['admin:read'])]
  private ?string $country = null;

  public function __construct()
  {
    $this->visitedAt = new \DateTimeImmutable();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getIp(): ?string
  {
    return $this->ip;
  }

  public function setIp(string $ip): static
  {
    $this->ip = $ip;
    return $this;
  }

  public function getVisitedAt(): ?\DateTimeImmutable
  {
    return $this->visitedAt;
  }

  public function setVisitedAt(\DateTimeImmutable $visitedAt): self
  {
    $this->visitedAt = $visitedAt;
    return $this;
  }

  public function getReferrer(): ?string
  {
    return $this->referrer;
  }

  public function setReferrer(?string $referrer): self
  {
    $this->referrer = $referrer;
    return $this;
  }

  public function getUserAgent(): ?string
  {
    return $this->userAgent;
  }

  public function setUserAgent(?string $userAgent): self
  {
    $this->userAgent = $userAgent;
    return $this;
  }

  public function getCountry(): ?string
  {
    return $this->country;
  }

  public function setCountry(?string $country): self
  {
    $this->country = $country;
    return $this;
  }

  public function isToday(): bool
  {
    return $this->visitedAt->format('Y-m-d') === (new \DateTimeImmutable())->format('Y-m-d');
  }
}

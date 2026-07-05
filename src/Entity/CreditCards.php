<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CreditCardsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: CreditCardsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class CreditCards
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups(['user:read'])]
  private ?int $id = null;

  #[ORM\Column(length: 180)]
  #[Groups(['user:read'])]
  private ?string $brand = null;

  #[ORM\ManyToOne(inversedBy: 'creditCards')]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read'])]
  private ?StripeCustomer $stripeCustomer = null;

  #[ORM\Column(type: Types::SMALLINT)]
  #[Groups(['user:read'])]
  private ?int $expMonth = null;

  #[ORM\Column(type: Types::SMALLINT)]
  #[Groups(['user:read'])]
  private ?int $expYear = null;

  #[ORM\Column(length: 80)]
  #[Groups(['user:read'])]
  private ?string $last4 = null;

  #[ORM\Column(length: 255)]
  private ?string $providerId = null;

  private ?string $token = null;

  #[ORM\Column]
  #[Groups(['user:read', 'user:write'])]
  private ?bool $isDefault = null;

  #[ORM\ManyToOne(inversedBy: 'creditCards')]
  #[ORM\JoinColumn(nullable: false)]
  private ?Users $user = null;

  #[ORM\OneToOne(cascade: ['persist', 'remove'])]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read'])]
  private ?PaymentMethods $paymentMethod = null;

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getBrand(): ?string
  {
    return $this->brand;
  }

  public function setBrand(string $brand): static
  {
    $this->brand = $brand;

    return $this;
  }

  public function getStripeCustomer(): ?StripeCustomer
  {
    return $this->stripeCustomer;
  }

  public function setStripeCustomer(?StripeCustomer $stripeCustomer): static
  {
    $this->stripeCustomer = $stripeCustomer;

    return $this;
  }

  public function getExpMonth(): ?int
  {
    return $this->expMonth;
  }

  public function setExpMonth(int $expMonth): static
  {
    $this->expMonth = $expMonth;

    return $this;
  }

  public function getExpYear(): ?int
  {
    return $this->expYear;
  }

  public function setExpYear(int $expYear): static
  {
    $this->expYear = $expYear;

    return $this;
  }

  public function getLast4(): ?string
  {
    return $this->last4;
  }

  public function setLast4(string $last4): static
  {
    $this->last4 = $last4;

    return $this;
  }

  public function getProviderId(): ?string
  {
    return $this->providerId;
  }

  public function setProviderId(string $providerId): static
  {
    $this->providerId = $providerId;

    return $this;
  }

  public function setToken(string $token): static
  {
    $this->token = $token;

    return $this;
  }

  public function getToken(): ?string
  {
    return $this->token;
  }

  public function isIsDefault(): ?bool
  {
    return $this->isDefault;
  }

  public function setIsDefault(bool $isDefault): static
  {
    $this->isDefault = $isDefault;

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

  public function getPaymentMethod(): ?PaymentMethods
  {
    return $this->paymentMethod;
  }

  public function setPaymentMethod(PaymentMethods $paymentMethod): static
  {
    $this->paymentMethod = $paymentMethod;

    return $this;
  }
}

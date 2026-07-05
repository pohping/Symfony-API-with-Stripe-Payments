<?php

/**
 * @deprecated message
 */

namespace App\Entity;

use App\Repository\PaymentMethodsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PaymentMethodsRepository::class)]
class PaymentMethods
{
  public const CREDIT_CARD = 'credit-card';

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups('user:read')]
  private ?int $id = null;

  #[ORM\Column(length: 80)]
  #[Groups('user:read')]
  private ?string $paymentMethodType = null;


  public function getId(): ?int
  {
    return $this->id;
  }

  public function getPaymentMethodType(): ?string
  {
    return $this->paymentMethodType;
  }

  public function setPaymentMethodType(string $paymentMethodType): static
  {
    $this->paymentMethodType = $paymentMethodType;

    return $this;
  }
}

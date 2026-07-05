<?php

declare(strict_types=1);

use Symfony\Component\Serializer\Attribute\Groups;

final class PaymentIntent
{

  #[Groups(['user:read'])]
  private string $clientSecret;

  #[Groups(['user:read'])]
  private float $amount;

  #[Groups(['user:read'])]
  private string $currency;

  #[Groups(['user:read'])]
  private string $status;

  public function __construct(string $clientSecret,  float $amount,  string $currency,  string $status)
  {
    $this->clientSecret = $clientSecret;
    $this->amount = $amount;
    $this->currency = $currency;
    $this->status = $status;
  }

  public function getClientSecret(): string
  {
    return $this->clientSecret;
  }

  public function getAmount(): float
  {
    return $this->amount;
  }

  public function getCurrency(): string
  {
    return $this->currency;
  }

  public function getStatus(): string
  {
    return $this->status;
  }
}

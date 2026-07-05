<?php

declare(strict_types=1);

namespace App\Service;

class TokenService
{
  private ?string $token = null;
  private ?string $secretKey = null;

  public function __construct(?string $secretKey)
  {
    $this->token = bin2hex(random_bytes(64));
    $this->secretKey = $secretKey;
  }

  public function getToken(): string
  {
    return $this->token;
  }

  public function setToken(string $token): self
  {
    $this->token = $token;

    return $this;
  }

  public function getHashedToken(): string
  {
    return hash_hmac(
      'sha512',
      $this->token,
      $this->secretKey
    );
  }

  public function generateToken(): string
  {
    return bin2hex(random_bytes(64));
  }
}

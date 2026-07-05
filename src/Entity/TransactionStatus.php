<?php

declare(strict_types=1);

namespace App\Entity;

enum TransactionStatus: string
{
  case PENDING            = 'pending';
  case PROCESSING         = 'processing';
  case SUCCEEDED          = 'succeeded';
  case FAILED             = 'failed';
  case CANCELLED          = 'cancelled';
  case REFUNDED           = 'refunded';
  case PARTIALLY_REFUNDED = 'partially_refunded';

  public function getLabel(): string
  {
    return match ($this) {
      self::PENDING            => 'Pending',
      self::PROCESSING         => 'Processing',
      self::SUCCEEDED          => 'Succeeded',
      self::FAILED             => 'Failed',
      self::CANCELLED          => 'Cancelled',
      self::REFUNDED           => 'Refunded',
      self::PARTIALLY_REFUNDED => 'Partially Refunded',
    };
  }

  public function isSuccessful(): bool
  {
    return $this === self::SUCCEEDED;
  }

  public function isFailed(): bool
  {
    return $this === self::FAILED || $this === self::CANCELLED;
  }

  public function isPending(): bool
  {
    return $this === self::PENDING || $this === self::PROCESSING;
  }

  public function isRefunded(): bool
  {
    return $this === self::REFUNDED || $this === self::PARTIALLY_REFUNDED;
  }

  public function canBeRefunded(): bool
  {
    return $this === self::SUCCEEDED;
  }
}

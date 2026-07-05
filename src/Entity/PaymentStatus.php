<?php

declare(strict_types=1);

namespace App\Entity;

enum PaymentStatus: string
{
  case REQUIRES_PAYMENT_METHOD = 'requires_payment_method';
  case REQUIRES_CONFIRMATION = 'requires_confirmation';
  case REQUIRES_ACTION = 'requires_action';
  case PROCESSING = 'processing';
  case REQUIRES_CAPTURE = 'requires_capture';
  case CANCELED = 'canceled';
  case SUCCEEDED = 'succeeded';

  public function getLabel(): string
  {
    return match ($this) {
      self::REQUIRES_PAYMENT_METHOD   => 'Requires Payment Method',
      self::REQUIRES_CONFIRMATION     => 'Requires Confirmation',
      self::PROCESSING                => 'Processing',
      self::REQUIRES_CAPTURE          => 'Requires Capture',
      self::CANCELED                  => 'Canceled',
      self::SUCCEEDED                 => 'Succeeded',
    };
  }

  public function isCompleted(): bool
  {
    return $this === self::SUCCEEDED;
  }

  public function isFailed(): bool
  {
    return $this === self::CANCELED;
  }

  public function isPending(): bool
  {
    return $this === self::PROCESSING || $this === self::REQUIRES_CONFIRMATION;
  }
}

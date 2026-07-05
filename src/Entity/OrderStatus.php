<?php

declare(strict_types=1);

namespace App\Entity;

enum OrderStatus: string
{
  case CHECKOUT  = 'checkout';
  case PAID      = 'paid';
  case FAILED    = 'failed';
  case SHIPPED   = 'shipped';
  case DELIVERED = 'delivered';
  case RETURNED  = 'returned';
  case COMPLETED = 'completed';

  /**
   * Get human-readable description
   */
  public function getLabel(): string
  {
    return match ($this) {
      self::CHECKOUT  => 'Checkout',
      self::PAID      => 'Paid',
      self::FAILED    => 'Payment Failed',
      self::SHIPPED   => 'Shipped',
      self::DELIVERED => 'Delivered',
      self::RETURNED  => 'Returned',
      self::COMPLETED => 'Completed',
    };
  }

  /**
   * Check if current status matches given status
   */
  public function is(self $status): bool
  {
    return $this === $status;
  }

  /**
   * Helper methods for common checks
   */
  public function isCheckout(): bool
  {
    return $this === self::CHECKOUT;
  }

  public function isPaid(): bool
  {
    return $this === self::PAID;
  }

  public function isFailed(): bool
  {
    return $this === self::FAILED;
  }

  public function isShipped(): bool
  {
    return $this === self::SHIPPED;
  }

  public function isDelivered(): bool
  {
    return $this === self::DELIVERED;
  }

  public function isReturned(): bool
  {
    return $this === self::RETURNED;
  }

  public function isCompleted(): bool
  {
    return $this === self::COMPLETED;
  }

  /**
   * Check if the order is in a final state (cannot be changed anymore)
   */
  public function isFinal(): bool
  {
    return in_array($this, [self::COMPLETED, self::RETURNED], true);
  }

  /**
   * Check if payment has been successfully processed
   */
  public function isPaymentSuccessful(): bool
  {
    return $this === self::PAID;
  }
}

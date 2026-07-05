<?php


/**
 * @deprecated message
 */

declare(strict_types=1);

namespace App\Entity;

enum PaymentMethod: string
{
  case CREDIT_CARD   = 'credit-card';
  case DEBIT_CARD    = 'debit-card';
  case PAYPAL        = 'paypal';
  case BANK_TRANSFER = 'bank-transfer';
  case CASH_ON_DELIVERY = 'cash-on-delivery';
  case APPLE_PAY     = 'apple-pay';
  case GOOGLE_PAY    = 'google-pay';

  public function getLabel(): string
  {
    return match ($this) {
      self::CREDIT_CARD       => 'Credit Card',
      self::DEBIT_CARD        => 'Debit Card',
      self::PAYPAL            => 'PayPal',
      self::BANK_TRANSFER     => 'Bank Transfer',
      self::CASH_ON_DELIVERY  => 'Cash on Delivery',
      self::APPLE_PAY         => 'Apple Pay',
      self::GOOGLE_PAY        => 'Google Pay',
    };
  }

  public function isOnlinePayment(): bool
  {
    return in_array($this, [
      self::CREDIT_CARD,
      self::DEBIT_CARD,
      self::PAYPAL,
      self::APPLE_PAY,
      self::GOOGLE_PAY,
    ], true);
  }
}

<?php

declare(strict_types=1);

namespace App\Event;

use App\Entity\Orders;
use Symfony\Contracts\EventDispatcher\Event;

final class OrderCompletedEvent extends Event
{
  public function __construct(private Orders $order) {}

  public function getOrder(): Orders
  {
    return $this->order;
  }
}

<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Doctrine\Common\Collections\Order;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class SortingParametersSubscriber implements EventSubscriberInterface
{
  public static function getSubscribedEvents(): array
  {
    return [
      KernelEvents::REQUEST => 'onKernelRequest',
    ];
  }

  public function onKernelRequest(RequestEvent $event): void
  {
    $request = $event->getRequest();

    // Only process JSON:API requests
    if ($request->getContentTypeFormat() !== 'jsonapi') {
      return;
    }

    $sort = $request->query->get('sort');

    if (empty($sort) || !is_string($sort)) {
      return;
    }

    $sorting = $this->parseSortParameter($sort);
    $request->attributes->set('_api_sorting', $sorting);
  }

  private function parseSortParameter(string $sort): array
  {
    $result = [];
    $fields = array_map('trim', explode(',', $sort));

    foreach ($fields as $field) {
      if (empty($field)) {
        continue;
      }

      $direction = Order::Ascending;

      if (str_starts_with($field, '-')) {
        $direction = Order::Descending;
        $field = substr($field, 1);
      }

      $result[$field] = $direction;
    }

    return $result;
  }
}

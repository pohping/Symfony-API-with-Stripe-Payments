<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class FilteringParametersSubscriber implements EventSubscriberInterface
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

    $filter = $request->query->all()['filter'] ?? null;

    if (empty($filter) || !\is_array($filter)) {
      return;
    }

    // Set filter for API Platform / custom handling
    $request->attributes->set('_api_filters', $filter);
  }
}

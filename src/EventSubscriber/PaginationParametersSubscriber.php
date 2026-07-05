<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class PaginationParametersSubscriber implements EventSubscriberInterface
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

    $page = $request->query->all()['page'] ?? null;

    if (empty($page) || !\is_array($page)) {
      return;
    }

    $request->attributes->set('_api_pagination', $page);
  }
}

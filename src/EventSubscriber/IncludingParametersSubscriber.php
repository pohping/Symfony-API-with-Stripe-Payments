<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class IncludingParametersSubscriber implements EventSubscriberInterface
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

    $include = $request->query->get('include');

    if (empty($include) || !\is_string($include)) {
      return;
    }

    $includeRelations = array_map('trim', explode(',', $include));
    $includeRelations = array_filter($includeRelations); // remove empty values

    if (!empty($includeRelations)) {
      $request->attributes->set('_api_included', $includeRelations);
    }
  }
}

<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Service\ShoppingSessionManager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class ResponseSubscriber implements EventSubscriberInterface
{
  public static function getSubscribedEvents(): array
  {
    return [
      KernelEvents::RESPONSE => 'onResponse',
    ];
  }

  public function onResponse(ResponseEvent $event): void
  {
    $request = $event->getRequest();

    if (!$request->attributes->get('clear_shopping_session_cookie')) {
      return;
    }

    $event->getResponse()
      ->headers
      ->clearCookie(ShoppingSessionManager::COOKIE_NAME);
  }
}

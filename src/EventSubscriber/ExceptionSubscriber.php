<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Exception\ValidationException;
use App\Service\JsonApiResponseService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class ExceptionSubscriber implements EventSubscriberInterface
{
  public function __construct(
    private readonly JsonApiResponseService $jsonApiResponseService,
  ) {}

  public static function getSubscribedEvents(): array
  {
    return [
      KernelEvents::EXCEPTION => 'onException',
    ];
  }

  public function onException(ExceptionEvent $event): void
  {
    $exception = $event->getThrowable();

    if (!$exception instanceof ValidationException) {
      return;
    }

    $errors = $exception->getViolationsAsArray(); // Use the improved method

    $response = $this->jsonApiResponseService->error(
      title: 'Validation failed',
      status: 422,
      details: $errors
    );

    $event->setResponse($response);
  }
}

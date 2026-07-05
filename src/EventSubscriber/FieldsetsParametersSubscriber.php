<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class FieldsetsParametersSubscriber implements EventSubscriberInterface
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

    // Only process JSON:API requests with 'fields' parameter
    if ($request->getContentTypeFormat() !== 'jsonapi') {
      return;
    }

    $fieldsParam = $request->query->all()['fields'] ?? null;

    if (empty($fieldsParam) || !\is_array($fieldsParam)) {
      return;
    }

    $sparseFieldsets = $this->parseFieldsets($fieldsParam);
    $request->attributes->set('_api_sparse_fieldset', $sparseFieldsets);
  }

  /**
   * Parse the 'fields' query parameter into a clean array
   */
  private function parseFieldsets(array $fieldsParam): array
  {
    $result = [];

    foreach ($fieldsParam as $resourceType => $fields) {
      if (\is_string($fields)) {
        $fields = array_filter(array_map('trim', explode(',', $fields)));
      }

      if (!empty($fields)) {
        $result[$resourceType] = $fields;
      }
    }

    return $result;
  }
}

<?php

declare(strict_types=1);

namespace App\Serializer;

use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Normalizes uncaught exceptions/FlattenException instances into the
 * JSON:API "errors" document shape.
 */
final class ErrorNormalizer implements NormalizerInterface
{
  public const FORMAT = 'jsonapi';

  public function __construct(private bool $debug = false) {}

  public function supportsNormalization(
    mixed $data,
    ?string $format = null,
    array $context = []
  ): bool {
    return self::FORMAT === $format &&
      ($data instanceof \Exception || $data instanceof FlattenException);
  }

  /**
   * {@inheritDoc}
   *
   * Support depends on the actual instance ($data instanceof ...), not
   * purely on $format, so results aren't safely cacheable by type.
   */
  public function getSupportedTypes(?string $format): array
  {
    return [
      'Exception' => false,
      FlattenException::class => false,
    ];
  }

  // TODO: this only ever emits a single error; JSON:API's "errors" is
  // meant to hold one entry per underlying problem (e.g. validation
  // errors), so multi-error responses should build the list elsewhere
  // and pass it through, or this normalizer should accept a collection.
  public function normalize(
    mixed $object,
    ?string $format = null,
    array $context = []
  ): array|string|int|float|bool|\ArrayObject|null {
    $data = [
      'status' => $this->getStatusCode($object),
      'detail' => $this->getErrorMessage($object, $this->debug),
    ];

    if ($this->debug) {
      $data['trace'] = $object->getTrace();
    }

    return ['errors' => [$data]];
  }

  /**
   * Only FlattenException exposes an HTTP status code; a plain
   * \Exception is treated as an unmapped internal server error.
   */
  private function getStatusCode(\Exception|FlattenException $object): int
  {
    return $object instanceof FlattenException
      ? $object->getStatusCode()
      : Response::HTTP_INTERNAL_SERVER_ERROR;
  }

  private function getErrorMessage(
    \Exception|FlattenException $object,
    bool $debug = false
  ): string {
    $message = $object->getMessage();

    if ($debug) {
      return $message;
    }

    // Outside debug mode, never leak internal exception messages for
    // server errors: fall back to the generic status text.
    $statusCode = $this->getStatusCode($object);
    if ($statusCode >= 500 && $statusCode < 600) {
      return Response::$statusTexts[$statusCode] ??
        Response::$statusTexts[Response::HTTP_INTERNAL_SERVER_ERROR];
    }

    return $message;
  }
}

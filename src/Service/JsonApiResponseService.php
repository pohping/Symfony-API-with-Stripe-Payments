<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final class JsonApiResponseService
{
  public function __construct(
    private readonly NormalizerInterface $normalizer,
  ) {}

  /**
   * Main method to return JSON:API formatted responses
   */
  public function getResponse(
    mixed $data = null,
    int $status = 200,
    array $context = []
  ): JsonResponse {
    $context = $this->mergeDefaultContext($context);

    $normalizedData = $this->normalizer->normalize($data, 'json', $context);

    // Add meta data if provided
    if (!empty($context['meta']) && is_array($context['meta'])) {
      $normalizedData['meta'] = array_merge(
        $normalizedData['meta'] ?? [],
        $context['meta']
      );
    }

    return new JsonResponse(
      $normalizedData,
      $status,
      ['Content-Type' => 'application/vnd.api+json']
    );
  }

  /**
   * Simple success response
   */
  public function success(mixed $data = null, int $status = 200): JsonResponse
  {
    return $this->getResponse($data, $status);
  }

  /**
   * Created response (201)
   */
  public function created(mixed $data = null): JsonResponse
  {
    return $this->getResponse($data, Response::HTTP_CREATED);
  }

  /**
   * No content response (204)
   */
  public function noContent(): JsonResponse
  {
    return new JsonResponse(null, Response::HTTP_NO_CONTENT);
  }

  /**
   * Error response (JSON:API format)
   */
  public function error(
    string $title,
    int $status = 400,
    array $details = [],
    ?string $source = null
  ): JsonResponse {
    $error = [
      'status' => (string) $status,
      'title'  => $title,
    ];

    if (!empty($details)) {
      $error['detail'] = $details;
    }

    if ($source) {
      $error['source'] = ['pointer' => $source];
    }

    return new JsonResponse([
      'errors' => [$error]
    ], $status, [
      'Content-Type' => 'application/vnd.api+json'
    ]);
  }

  private function mergeDefaultContext(array $context): array
  {
    $default = [
      'is_resource_object' => true,
      'groups' => ['user:read'],
      'circular_reference_handler' => fn($object) => [
        'id' => $object->getId() ?? null
      ],
    ];

    return array_merge($default, $context);
  }
}

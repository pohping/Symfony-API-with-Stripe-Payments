<?php

declare(strict_types=1);

namespace App\Serializer;

use App\Service\PropertyMetadataService;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Normalizes a Symfony validator ConstraintViolationList into the JSON:API
 * "errors" document shape, pointing each violation at its source
 * attribute/relationship via a JSON pointer.
 */
final class ConstraintViolationListNormalizer implements NormalizerInterface
{
  public const FORMAT = 'jsonapi';

  public function __construct(
    private PropertyMetadataService $propertyMetadataService
  ) {}

  public function normalize(
    mixed $object,
    ?string $format = null,
    array $context = []
  ): array|string|int|float|bool|\ArrayObject|null {
    $violations = [];

    foreach ($object as $violation) {
      $violations[] = [
        'source' => [
          'pointer' => $this->getSourcePointerFromViolation($violation),
        ],
        'detail' => $violation->getMessage(),
      ];
    }

    return ['errors' => $violations];
  }

  public function supportsNormalization(
    mixed $data,
    ?string $format = null,
    array $context = []
  ): bool {
    return self::FORMAT === $format && $data instanceof ConstraintViolationListInterface;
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
      ConstraintViolationListInterface::class => false,
    ];
  }

  /**
   * Builds the JSON:API source pointer for a violation, distinguishing
   * plain attributes from relationships so the client can locate the
   * offending field in the request document.
   */
  private function getSourcePointerFromViolation(
    ConstraintViolationInterface $violation
  ): string {
    $fieldName = $violation->getPropertyPath();

    if (!$fieldName) {
      return 'data';
    }

    $class = \get_class($violation->getRoot());
    $type = $this->propertyMetadataService->create($class, $fieldName);

    if ($type->isOne() || $type->isMany()) {
      return "data/relationships/$fieldName";
    }

    return "data/attributes/$fieldName";
  }
}

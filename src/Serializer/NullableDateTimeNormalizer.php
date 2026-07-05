<?php

declare(strict_types=1);

namespace App\Serializer;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

/**
 * Short-circuits denormalization of a null "date" value straight to null,
 * bypassing Symfony's built-in DateTimeNormalizer (which would otherwise
 * throw trying to parse an empty string/null as a date).
 */
final class NullableDateTimeNormalizer implements DenormalizerInterface
{
  public const FORMAT = 'jsonapi';

  private const SUPPORTED_TYPES = [
    \DateTimeInterface::class => true,
    \DateTimeImmutable::class => true,
    \DateTime::class => true,
  ];

  public function denormalize(
    mixed $data,
    string $type,
    ?string $format = null,
    array $context = []
  ): ?\DateTimeInterface {
    return null;
  }

  public function supportsDenormalization(
    mixed $data,
    string $type,
    ?string $format = null,
    array $context = []
  ): bool {
    return $format === self::FORMAT &&
      isset(self::SUPPORTED_TYPES[$type]) &&
      $data === null;
  }

  /**
   * {@inheritDoc}
   *
   * Support is keyed off the exact incoming $type string plus $data being
   * null, not purely a cacheable-by-type check, so this is left
   * non-cacheable even though the set of supported types is fixed.
   */
  public function getSupportedTypes(?string $format): array
  {
    return array_fill_keys(array_keys(self::SUPPORTED_TYPES), false);
  }
}

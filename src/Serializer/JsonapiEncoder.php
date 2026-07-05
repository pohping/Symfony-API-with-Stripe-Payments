<?php

declare(strict_types=1);

namespace App\Serializer;

use Symfony\Component\Serializer\Encoder\JsonEncoder;

class JsonapiEncoder extends JsonEncoder
{
  const FORMAT = 'jsonapi';

  /**
   * {@inheritdoc}
   */
  public function supportsEncoding(string $format): bool
  {
    return self::FORMAT === $format;
  }

  /**
   * {@inheritdoc}
   */
  public function supportsDecoding(string $format): bool
  {
    return self::FORMAT === $format;
  }
}

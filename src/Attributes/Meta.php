<?php

namespace App\Attributes;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_PROPERTY)]
class Meta
{
  public function __construct(public string $query, public array $params, public array $scalarResult) {}

  public static function addParameter(string $key, string $field, string $type)
  {
    return ['key' => $key, 'field' => $field, 'type' => $type];
  }
}

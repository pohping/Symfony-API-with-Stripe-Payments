<?php

namespace App\Attributes;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_PROPERTY)]
class Link
{
  public function __construct(public string $route, public string $name, public array $params) {}
}

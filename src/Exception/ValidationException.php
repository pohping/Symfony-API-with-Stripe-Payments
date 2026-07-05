<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\ConstraintViolationListInterface;

final class ValidationException extends UnprocessableEntityHttpException
{
  private ConstraintViolationListInterface $violations;

  public function __construct(
    ConstraintViolationListInterface $violations,
    string $message = 'Validation failed.',
    array $headers = [],
    int $code = 0,
    ?\Throwable $previous = null
  ) {
    parent::__construct($message, $previous, $code, $headers);
    $this->violations = $violations;
  }

  public function getViolations(): ConstraintViolationListInterface
  {
    return $this->violations;
  }

  public function getViolationsAsArray(): array
  {
    $errors = [];

    foreach ($this->violations as $violation) {
      $errors[$violation->getPropertyPath()][] = $violation->getMessage();
    }

    return $errors;
  }

  public function __toString(): string
  {
    return (string) $this->violations;
  }
}

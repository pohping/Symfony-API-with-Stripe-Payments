<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\PreconditionRequiredHttpException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class ReCaptchaService
{
  public function __construct(
    private RequestStack $requestStack,
    private HttpClientInterface $client,
    private string $secret,
    private readonly float $minimumScore = 0.5,
  ) {}

  /**
   * Verify reCAPTCHA and throw exception if invalid
   */
  public function verify()
  {
    $request = $this->requestStack->getCurrentRequest();
    $token = $request->headers->get('recaptcha');

    if (empty($token)) {
      throw new BadRequestHttpException('reCAPTCHA token is required.');
    }


    $response = $this->client->request(
      'POST',
      'https://www.google.com/recaptcha/api/siteverify',
      [
        'query' => ['secret' => $this->secret, 'response' => $token]
      ]
    );

    $data = $response->toArray();

    if (!($data['success'] ?? false)) {
      throw new PreconditionRequiredHttpException('reCAPTCHA verification failed.');
    }

    $score = (float)($data['score'] ?? 0);

    if ($score < $this->minimumScore) {
      throw new PreconditionRequiredHttpException(
        \sprintf('reCAPTCHA score too low: %.2f (minimum required: %.2f)', $score, $this->minimumScore)
      );
    }
  }

  /**
   * Check reCAPTCHA without throwing (for optional validation)
   */
  public function isValid(): bool
  {
    try {
      $this->verify();
      return true;
    } catch (\Exception $e) {
      return false;
    }
  }

  /**
   * Get detailed verification result
   */
  public function getVerificationResult(): array
  {
    $request = $this->requestStack->getCurrentRequest();
    $token = $request->headers->get('recaptcha');

    if (empty($token)) {
      return ['success' => false, 'error' => 'Token missing'];
    }

    $response = $this->client->request('POST', 'https://www.google.com/recaptcha/api/siteverify', [
      'query' => [
        'secret' => $this->secret,
        'response' => $token,
      ],
    ]);

    $data = $response->toArray();

    return [
      'success' => $data['success'] ?? false,
      'score' => $data['score'] ?? 0,
      'action' => $data['action'] ?? null,
      'timestamp' => $data['challenge_ts'] ?? null,
    ];
  }
}

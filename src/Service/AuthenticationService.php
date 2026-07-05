<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\RefreshToken;
use App\Entity\Users;
use App\Service\TokenService;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class AuthenticationService
{
  public const REFRESH_TOKEN_NAME = 'REFRESH-TOKEN';

  public function __construct(
    private readonly JWTTokenManagerInterface $jwtManager,
    private readonly TokenService $tokenService,
    private readonly EntityManagerInterface $em,
    private readonly UrlGeneratorInterface $urlGenerator,
    private readonly JsonApiResponseService $jsonApiResponseService,
  ) {}

  public function success(Users $user, int $status = 200): Response
  {
    $response = $this->jsonApiResponseService->getResponse($user, $status);

    $this->setAccessTokenCookie($user, $response);
    $this->setRefreshTokenCookie($user, $response);

    return $response;
  }

  private function setAccessTokenCookie(Users $user, Response $response): void
  {
    $token = $this->jwtManager->create($user);

    $cookie = Cookie::create('BEARER')
      ->withValue($token)
      ->withExpires('+1 hour')
      ->withSecure(true)
      ->withHttpOnly(true)
      ->withSameSite(Cookie::SAMESITE_NONE);

    $response->headers->setCookie($cookie);
  }

  private function setRefreshTokenCookie(Users $user, Response $response): void
  {
    $expiry = (new \DateTimeImmutable())->modify('+3 months');
    $plainToken = $this->tokenService->getToken();

    // Save refresh token entity
    $refreshToken = new RefreshToken($user, $this->tokenService->getHashedToken(), $expiry);
    $this->em->persist($refreshToken);
    $this->em->flush();

    $cookie = Cookie::create(self::REFRESH_TOKEN_NAME)
      ->withValue($plainToken)
      ->withExpires($expiry)
      ->withSecure(true)
      ->withHttpOnly(true)
      ->withSameSite(Cookie::SAMESITE_NONE)
      ->withPath($this->urlGenerator->generate('app_account_renewaccesstoken'));

    $response->headers->setCookie($cookie);
  }

  public function clearCookies(Response $response): Response
  {
    $response->headers->clearCookie('BEARER', '/');
    $response->headers->clearCookie(
      self::REFRESH_TOKEN_NAME,
      $this->urlGenerator->generate('app_account_renewaccesstoken')
    );

    return $response;
  }
}

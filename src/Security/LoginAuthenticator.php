<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\RefreshToken;
use App\Entity\Users;
use App\Service\AuthenticationService;
use App\Service\ReCaptchaService;
use App\Service\TokenService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\PreconditionRequiredHttpException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\PasswordUpgradeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;

class LoginAuthenticator extends AbstractAuthenticator
{
  public function __construct(
    private readonly ReCaptchaService $reCaptchaService,
    private readonly TokenService $tokenService,
    private readonly AuthenticationService $authenticationService,
    private readonly EntityManagerInterface $em,
    private readonly int $refreshTokenTtl = 7776000, // 90 days
  ) {}

  public function supports(Request $request): ?bool
  {
    return $request->attributes->get('_route') === 'app_security_login';
  }

  public function authenticate(Request $request): Passport
  {
    // Verify reCAPTCHA
    try {
      $this->reCaptchaService->verify();
    } catch (\Exception $e) {
      throw new PreconditionRequiredHttpException('reCAPTCHA verification failed.');
    }

    $credentials = $this->getCredentials($request);

    $passport = new Passport(
      new UserBadge($credentials['email']),
      new PasswordCredentials($credentials['password'])
    );

    // Enable remember me / password upgrade
    $passport->addBadge(new PasswordUpgradeBadge($credentials['password']));

    return $passport;
  }

  private function getCredentials(Request $request): array
  {
    $data = json_decode($request->getContent(), true);

    if (!isset($data['email']) || !\is_string($data['email'])) {
      throw new BadRequestHttpException('Valid email is required.');
    }

    if (!isset($data['password']) || !\is_string($data['password'])) {
      throw new BadRequestHttpException('Valid password is required.');
    }

    return $data;
  }

  public function onAuthenticationSuccess(
    Request $request,
    TokenInterface $token,
    string $firewallName
  ): ?Response {
    /** @var Users $user */
    $user = $token->getUser();

    $response = $this->authenticationService->success($user);

    // Optional: Handle "Remember Me"
    $data = json_decode($request->getContent(), true);
    if (!empty($data['rememberMe'])) {
      $this->createRefreshToken($user, $response);
    }

    return $response;
  }

  private function createRefreshToken(object $user, Response $response): void
  {
    $expiryAt = (new \DateTimeImmutable())->modify("+{$this->refreshTokenTtl} seconds");
    $hashedToken = $this->tokenService->getHashedToken();

    $refreshToken = new RefreshToken($user, $hashedToken, $expiryAt);

    $this->em->persist($refreshToken);
    $this->em->flush();

    $response->headers->setCookie(
      Cookie::create('refresh_token', $this->tokenService->getToken(), $expiryAt, '/')
    );
  }

  public function onAuthenticationFailure(
    Request $request,
    AuthenticationException $exception
  ): ?Response {
    return new JsonResponse([
      'errors' => [
        [
          'status' => '401',
          'title' => 'Invalid credentials',
          'detail' => 'The email or password you entered is incorrect.'
        ]
      ]
    ], Response::HTTP_UNAUTHORIZED);
  }
}

<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\ShoppingSession;
use App\Entity\Users;
use App\Repository\ShoppingSessionRepository;
use App\Utils\Token;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

final class ShoppingSessionManager
{
  public const COOKIE_NAME = 'shopping-session';
  public const COOKIE_LIFETIME = 7776000; // 90 days in seconds

  public function __construct(
    private readonly ShoppingSessionRepository $shoppingSessionRepository,
    private readonly RequestStack $requestStack,
    private readonly Security $security,
    private readonly EntityManagerInterface $em,
  ) {}

  public function getCurrentSession(): ?ShoppingSession
  {
    $user = $this->getLoggedInUser();

    // Logged-in user: get their persistent session
    if ($user) {
      return $this->shoppingSessionRepository->findOneBy(['user' => $user]);
    }

    // Guest user: get session by token from cookie
    if ($token = $this->getGuestToken()) {
      return $this->shoppingSessionRepository->findOneBy(['token' => $token]);
    }

    return null;
  }

  public function getCurrentOrCreate(): ShoppingSession
  {
    $session = $this->getCurrentSession();

    if ($session) {
      return $session;
    }

    return $this->createNewSession();
  }

  public function createNewSession(): ShoppingSession
  {
    $session = new ShoppingSession();

    $user = $this->getLoggedInUser();

    if ($user) {
      $session->setUser($user);
    } else {
      $token = (new Token())->getToken();
      $session->setToken($token);

      // Set cookie for guest users
      $this->setGuestCookie($token);
    }

    $this->em->persist($session);
    $this->em->flush();

    return $session;
  }

  public function clearCurrentSession(Response $response): void
  {
    $session = $this->getCurrentSession();

    if ($session) {
      $this->em->remove($session);
      $this->em->flush();
    }

    // Clear cookie
    $response->headers->clearCookie(self::COOKIE_NAME);
  }

  private function getLoggedInUser(): ?Users
  {
    return $this->security->getUser();
  }

  private function getGuestToken(): ?string
  {
    return $this->requestStack->getCurrentRequest()?->cookies->get(self::COOKIE_NAME);
  }

  private function setGuestCookie(string $token): void
  {
    $request = $this->requestStack->getCurrentRequest();
    if (!$request) {
      return;
    }

    $cookie = Cookie::create(self::COOKIE_NAME)
      ->withValue($token)
      ->withExpires(self::COOKIE_LIFETIME)
      ->withSecure(true)
      ->withHttpOnly(false)
      ->withSameSite(Cookie::SAMESITE_LAX);

    $request->attributes->set('_response', fn(Response $response) => $response->headers->setCookie($cookie));
  }
}

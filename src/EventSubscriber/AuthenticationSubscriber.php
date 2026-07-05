<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Entity\ShoppingSession;
use App\Entity\Users;
use App\Repository\ShoppingSessionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Event\AuthenticationSuccessEvent;

final class AuthenticationSubscriber implements EventSubscriberInterface
{
  public function __construct(
    private readonly EntityManagerInterface $em,
    private readonly RequestStack $requestStack,
    private readonly ShoppingSessionRepository $shoppingSessionRepository,
  ) {}

  public static function getSubscribedEvents(): array
  {
    return [
      AuthenticationSuccessEvent::class => 'onAuthenticationSuccess',
    ];
  }

  public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void
  {
    $user = $event->getAuthenticationToken()->getUser();

    if ($user instanceof Users) {
      $this->mergeGuestCartIntoUserCart($user);
    }
  }

  private function mergeGuestCartIntoUserCart(Users $user): void
  {
    $token = $this->requestStack->getCurrentRequest()?->cookies->get('shopping-session');

    if (!$token) {
      return;
    }

    $guestSession = $this->shoppingSessionRepository->findOneBy(['token' => $token]);

    if (!$guestSession || $guestSession->getCartItems()->isEmpty()) {
      return;
    }

    $userSession = $user->getShoppingSession() ?? $this->createUserShoppingSession($user);

    // Merge cart items (handle duplicates)
    foreach ($guestSession->getCartItems() as $guestItem) {
      $userSession->addOrUpdateCartItem($guestItem);
    }

    // Clean up guest session
    $this->em->remove($guestSession);
    $this->em->flush();
  }

  private function createUserShoppingSession(Users $user): ShoppingSession
  {
    $session = new ShoppingSession();
    $session->setUser($user);
    $this->em->persist($session);

    return $session;
  }
}

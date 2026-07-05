<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Entity\ReviewRequest;
use App\Event\OrderCompletedEvent;
use App\Event\OrderPlacedEvent;
use App\Repository\ReviewRequestRepository;
use App\Service\ShoppingSessionManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

final class StoreSubscriber implements EventSubscriberInterface
{
  public function __construct(
    private readonly RequestStack $requestStack,
    private readonly ShoppingSessionManager $shoppingSessionManager,
    private readonly EntityManagerInterface $em,
    private readonly ReviewRequestRepository $reviewRequestRepository,
    private readonly Security $security,
  ) {}

  public static function getSubscribedEvents(): array
  {
    return [
      OrderPlacedEvent::class => 'onOrderPlaced',
      OrderCompletedEvent::class => 'onOrderCompleted',
    ];
  }

  public function onOrderPlaced(OrderPlacedEvent $event): void
  {
    $order = $event->getOrder();

    // Remove the guest shopping session
    $session = $this->shoppingSessionManager->getCurrentSession();
    if ($session) {
      $this->em->remove($session);
    }

    // Update stock quantities
    foreach ($order->getItems() as $item) {
      $product = $item->getProduct();
      $product->deductStock($item->getQuantity());
    }

    $this->em->flush();


    // Tell the response subscriber to clear the cookie
    $request = $this->requestStack->getCurrentRequest();

    if ($request) {
      $request->attributes->set('clear_shopping_session_cookie', true);
    }
  }

  public function onOrderCompleted(OrderCompletedEvent $event): void
  {
    $order = $event->getOrder();
    $user = $this->security->getUser();

    if (!$user) {
      return;
    }

    foreach ($order->getItems() as $item) {
      $product = $item->getProduct();

      // Skip if user already has a review ticket for this product
      $existingTicket = $this->reviewRequestRepository->findOneBy([
        'user' => $user,
        'product' => $product
      ]);

      if ($existingTicket) {
        continue;
      }

      // Create review ticket
      $reviewTicket = new ReviewRequest();
      $reviewTicket
        ->setUser($user)
        ->setProduct($product)
        ->setExpiredAt((new \DateTimeImmutable())->modify('+7 days'));

      $this->em->persist($reviewTicket);
    }

    $this->em->flush();
  }
}

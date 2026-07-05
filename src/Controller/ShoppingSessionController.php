<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ShoppingSessionManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class ShoppingSessionController extends BaseController
{
  #[Route('/users/me/shopping-sessions', methods: ['GET'])]
  public function showCurrentUserSession(
    ShoppingSessionManager $shoppingSessionManager
  ): Response {
    $session = $shoppingSessionManager->getCurrentSession();

    return $this->jsonapi($session);
  }

  #[Route('/users/me/shopping-sessions', methods: ['DELETE'])]
  public function clearCurrentSession(
    ShoppingSessionManager $shoppingSessionManager
  ): Response {
    $session = $shoppingSessionManager->getCurrentSession();

    if ($session) {
      $this->em->remove($session);
      $this->em->flush();
    }

    return $this->jsonapi(null, 204);
  }

  #[Route('/shopping-session/summary', methods: ['GET'])]
  public function summary(
    ShoppingSessionManager $shoppingSessionManager
  ): Response {
    $session = $shoppingSessionManager->getCurrentSession();

    if (!$session) {
      return $this->response(null);
    }

    return $this->jsonapi([
      'total' => $session->getTotal(),
      'subTotal' => $session->getSubTotal(),
      'shippingFee' => $session->getEstimatedShippingFee(),
      'itemCount' => $session->getCartItems()->count(),
    ]);
  }
}

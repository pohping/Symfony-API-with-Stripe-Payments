<?php

/**
 * @deprecated Not neccessary to create 
 */

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Users;
use App\Repository\ShoppingSessionRepository;
use App\Service\StripeService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class CheckoutController extends BaseController
{
  #[Route('/checkout', methods: ['POST'])]
  public function checkout(
    Request $request,
    ShoppingSessionRepository $shoppingSessionRepository,
    StripeService $stripeService
  ): Response {
    $token = $request->cookies->get('shopping-session');

    if (!$token) {
      throw new BadRequestHttpException('Shopping session token is required.');
    }

    $shoppingSession = $shoppingSessionRepository->findOneBy(['token' => $token]);

    if (!$shoppingSession) {
      throw new NotFoundHttpException('Shopping session not found.');
    }

    $cartItems = $shoppingSession->getCartItems();

    if (\count($cartItems) === 0) {
      throw new BadRequestHttpException('Your cart is empty.');
    }

    // Calculate total and update stock
    $totalAmount = 0.0;

    foreach ($cartItems as $cartItem) {
      $product = $cartItem->getProduct();

      if (!$product) {
        continue;
      }

      // Check stock
      if ($cartItem->getQuantity() > $product->getStock()) {
        throw new BadRequestHttpException(
          \sprintf('Insufficient stock for product: %s', $product->getTitle())
        );
      }

      // Deduct stock
      $product->deductStock($cartItem->getQuantity());

      // Calculate subtotal
      $totalAmount += $cartItem->getSumPrice();
    }

    /** @var Users $user */
    $user = $this->getUser();

    // Create Payment Intent
    $paymentIntent = $stripeService->createPaymentIntent([
      'amount' => (int) ($totalAmount * 100), // Convert to cents
      'currency' => 'usd',
      'metadata' => [
        'shopping_session_id' => $shoppingSession->getId(),
        'user_id' => $user->getId(),
      ],
      'automatic_payment_methods' => [
        'enabled' => true,
      ],
    ]);

    $this->em->flush();


    return $this->response([
      'clientSecret' => $paymentIntent->client_secret,
      'total' => $totalAmount,
    ]);
  }
}

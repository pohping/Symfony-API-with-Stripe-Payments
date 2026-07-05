<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Payments;
use App\Entity\PaymentStatus;
use App\Repository\PaymentsRepository;
use App\Service\ShoppingSessionManager;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\Exception\AccessDeniedException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

#[Route('/api')]
final class PaymentController extends BaseController
{
  #[Route('/payments/{id}', methods: ['GET'])]
  public function show(string $id, PaymentsRepository $paymentsRepository, StripeService $stripeService): Response
  {
    $payment = $paymentsRepository->find($id);

    if (!$payment) {
      throw new NotFoundHttpException('Payment not found.');
    }

    $paymentIntent = $stripeService->retrievePaymentIntent($payment->getProviderKey());

    return $this->response($payment, 200, [
      'meta' => [
        'stripeStatus' => $paymentIntent->status,
        'clientSecret' => $paymentIntent->client_secret,
      ]
    ]);
  }

  #[Route('/payments', methods: ['POST'])]
  public function create(StripeService $stripeService, ShoppingSessionManager $shoppingSessionManager): Response
  {
    $shoppingSession = $shoppingSessionManager->getCurrentSession();

    if (!$shoppingSession || $shoppingSession->getCartItems()->isEmpty()) {
      throw new BadRequestHttpException('Your cart is empty.');
    }

    $payment = $shoppingSession->getPayment();

    // Create new Payment if not exists
    if ($payment === null) {
      $payment = new Payments();

      $paymentIntent = $stripeService->createPaymentIntent([
        'amount' => (int) round($shoppingSession->getTotal() * 100), // Convert to cents
        'currency' => 'myr',
        'payment_method_types' => ['card', 'fpx'],
        'metadata' => [
          'shopping_session_id' => (string) $shoppingSession->getId(),
        ],
      ]);

      $payment
        ->setAmount((string)$shoppingSession->getTotal())
        ->setProviderKey($paymentIntent->id)
        ->setStatus(PaymentStatus::REQUIRES_PAYMENT_METHOD);

      $this->em->persist($payment);
      $shoppingSession->setPayment($payment);
    } // Update existing payment amount if needed
    else {
      try {
        $paymentIntent = $stripeService->updatePaymentIntent(
          $payment->getProviderKey(),
          [
            'amount' => (int) round($shoppingSession->getTotal() * 100),
          ]
        );

        $payment->setAmount((string)$shoppingSession->getTotal());
      } catch (\Exception $e) {
        throw new UnprocessableEntityHttpException('Failed to update payment intent.');
      }
    }

    $this->em->flush();

    return $this->jsonapi($payment);
  }

  #[Route('/payments/{id}', methods: ['PATCH'])]
  public function edit(string $id, StripeService $stripeService)
  {;
    $payment = $this->handleRequest(Payments::class, ['user:write']);

    // Verify the payment exists and belongs to the current user
    if ($payment->getId() !== (int)$id) {
      throw new BadRequestHttpException('ID mismatch between URL and payload.');
    }

    $user = $this->getUser();
    if (!$user) {
      throw new AccessDeniedException('You must be logged in.');
    }

    // Security check: ensure user owns the card
    $card = $payment->getCard();
    if ($card && $card->getUser() !== $user) {
      throw new AccessDeniedException('You do not have permission to modify this payment.');
    }

    if (!$payment) {
      throw new NotFoundHttpException('Payment not found.');
    }
    // Update PaymentIntent on Stripe if card is attached
    if ($card) {
      try {
        $paymentIntent = $stripeService->updatePaymentIntent(
          $payment->getProviderKey(),
          [
            'customer' => $card->getStripeCustomer()->getProviderId(),
            'payment_method' => $card->getProviderId(),
          ]
        );

        $payment->setStatus(PaymentStatus::from($paymentIntent->status));
      } catch (\Exception $e) {
        throw new UnprocessableEntityHttpException('Failed to update payment on Stripe.');
      }
    }

    $this->em->flush();

    return $this->jsonapi($payment);
  }

  #[Route('/session/payment', methods: ['GET'])]
  public function showBySession(StripeService $stripeService, ShoppingSessionManager $shoppingSessionManager, EntityManagerInterface $em)
  {
    $shoppingSession = $shoppingSessionManager->getCurrentSession();

    if (!$shoppingSession) {
      throw new NotFoundHttpException('No active shopping session found.');
    }

    if ($shoppingSession === null) {
      throw new NotFoundHttpException('No payment found for current shopping session');
    }

    $payment = $shoppingSession->getPayment();

    // Create new payment if none exists
    if ($payment === null) {
      $payment = new Payments();

      $paymentIntent = $stripeService->createPaymentIntent([
        'amount' => (int) round($shoppingSession->getTotal() * 100), // in cents
        'currency' => 'myr',
        'payment_method_types' => ['card', 'fpx'],
        'metadata' => [
          'shopping_session_id' => (string) $shoppingSession->getId(),
        ],
      ]);

      $payment
        ->setAmount((string)$shoppingSession->getTotal())
        ->setProviderKey($paymentIntent->id)
        ->setStatus(PaymentStatus::REQUIRES_PAYMENT_METHOD);

      $this->em->persist($payment);
      $shoppingSession->setPayment($payment);
    }
    // Update existing payment amount if needed
    else {
      try {
        $paymentIntent = $stripeService->updatePaymentIntent(
          $payment->getProviderKey(),
          [
            'amount' => (int) round($shoppingSession->getTotal() * 100),
          ]
        );

        $payment->setAmount((string)$shoppingSession->getTotal());
      } catch (\Exception $e) {
        throw new UnprocessableEntityHttpException('Failed to update payment on Stripe.');
      }
    }

    $this->em->flush();

    // Retrieve fresh payment intent for client secret
    $paymentIntent = $stripeService->retrievePaymentIntent($payment->getProviderKey());

    return $this->jsonapi($payment, Response::HTTP_OK, [
      'meta' => [
        'clientSecret' => $paymentIntent->client_secret,
        'status' => $paymentIntent->status,
      ]
    ]);
  }
}

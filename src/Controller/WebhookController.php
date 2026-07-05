<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\OrderStatus;
use App\Entity\PaymentStatus;
use App\Event\OrderCompletedEvent;
use App\Repository\OrdersRepository;
use App\Repository\PaymentsRepository;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class WebhookController extends AbstractController
{
  public function __construct(
    private PaymentsRepository $paymentsRepository,
    private EntityManagerInterface $em,
    private OrdersRepository $ordersRepository,
    private LoggerInterface $logger,
    private EventDispatcherInterface $eventDispatcher,
    private Request $request,
    private StripeService $stripeService,
  ) {}

  #[Route('/webhook/stripe', name: 'api_webhook_stripe', methods: ['POST'])]
  public function stripeWebhook(): Response
  {
    $payload = $this->request->getContent();
    $signature = $this->request->headers->get('stripe-signature');

    if (empty($payload) || empty($signature)) {
      throw new BadRequestHttpException('Invalid webhook payload or signature.');
    }

    try {
      $event = $this->stripeService->constructEvent($payload, $signature);
    } catch (\Exception $e) {
      $this->logger->error('Stripe webhook signature verification failed', [
        'error' => $e->getMessage()
      ]);
      return new Response('Invalid signature', 400);
    }

    $this->logger->info('Stripe webhook received', [
      'event_type' => $event->type,
      'event_id' => $event->id,
    ]);

    match ($event->type) {
      'payment_intent.succeeded' => $this->handlePaymentSucceeded($event),
      'payment_intent.payment_failed' => $this->handlePaymentFailed($event),
      default => $this->logger->info('Unhandled Stripe event type', ['type' => $event->type]),
    };

    return new Response('Webhook received', 200);
  }

  private function handlePaymentSucceeded(object $event)
  {
    $paymentIntent = $event->data->object;

    $payment = $this->paymentsRepository->findOneBy([
      'providerKey' => $paymentIntent->id
    ]);


    if (!$payment) {
      $this->logger->warning('Payment not found for webhook', ['payment_intent_id' => $paymentIntent->id]);
      return;
    }

    $payment->setStatus(PaymentStatus::SUCCEEDED);

    $order = $payment->getOrder();
    if ($order) {
      $order->setStatus(OrderStatus::PAID);
      $this->eventDispatcher->dispatch(new OrderCompletedEvent($order));
    }

    $this->em->flush();

    $this->logger->info('Payment succeeded', [
      'payment_id' => $payment->getId(),
      'order_id' => $order?->getId()
    ]);
  }

  private function handlePaymentFailed(object $event): void
  {
    $paymentIntent = $event->data->object;

    $payment = $this->paymentsRepository->findOneBy([
      'providerKey' => $paymentIntent->id
    ]);

    if ($payment) {
      $payment->setStatus(PaymentStatus::CANCELED);
      $this->em->flush();

      $this->logger->warning('Payment failed', [
        'payment_id' => $payment->getId()
      ]);
    }
  }
}

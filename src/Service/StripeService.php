<?php

declare(strict_types=1);

namespace App\Service;

use Stripe\Event;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;
use Stripe\StripeClient;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class StripeService
{
  private readonly StripeClient $stripe;

  public function __construct(
    string $secretKey,
    private readonly bool $isDev,
    private readonly UrlGeneratorInterface $urlGenerator,
  ) {
    \Stripe\Stripe::setApiKey($secretKey);
    $this->stripe = new StripeClient($secretKey);

    // Create webhook endpoint in production only
    if (!$this->isDev) {
      $this->createWebhookEndpoint();
    }
  }

  private function createWebhookEndpoint(): void
  {
    try {
      $this->stripe->webhookEndpoints->create([
        'enabled_events' => [
          Event::PAYMENT_INTENT_SUCCEEDED,
          Event::PAYMENT_INTENT_PAYMENT_FAILED,
          Event::PAYMENT_INTENT_REQUIRES_ACTION,
        ],
        'url' => $this->urlGenerator->generate(
          'app_webhook_stripe',
          [],
          UrlGeneratorInterface::ABSOLUTE_URL
        ),
      ]);
    } catch (ApiErrorException $e) {
      // Webhook may already exist - this is usually fine
    }
  }

  /**
   * Safely construct event from webhook payload (especially useful in dev)
   */
  public function constructEvent(string $payload, string $signature): Event
  {
    $webhookSecret = $this->isDev
      ? 'whsec_32829d79c4c189e5a301995a59b28073c9557098764411e75ecee512ba0652d7'
      : $_ENV['STRIPE_WEBHOOK_SECRET'] ?? null;

    return \Stripe\Webhook::constructEvent($payload, $signature, $webhookSecret);
  }

  public function getEvent(string $eventId): Event
  {
    return $this->stripe->events->retrieve($eventId);
  }


  public function createPaymentIntent(array $params): PaymentIntent
  {
    return $this->stripe->paymentIntents->create($params);
  }

  public function updatePaymentIntent(string $id, array $params): PaymentIntent
  {
    return $this->stripe->paymentIntents->update($id, $params);
  }

  public function retrievePaymentIntent(string $id): PaymentIntent
  {
    return $this->stripe->paymentIntents->retrieve($id);
  }

  public function retrievePaymentMethod(string $id)
  {
    return $this->stripe->paymentMethods->retrieve($id);
  }

  public function createCustomer(array $params): array
  {
    return $this->stripe->customers->create($params)->toArray();
  }

  public function createSource(string $customerId, array $params): array
  {
    return $this->stripe->customers->createSource($customerId, $params)->toArray();
  }

  public function deleteSource(string $customerId, string $sourceId): array
  {
    return $this->stripe->customers->deleteSource($customerId, $sourceId)->toArray();
  }
}

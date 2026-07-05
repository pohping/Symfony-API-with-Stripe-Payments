<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\CreditCards;
use App\Entity\StripeCustomer;
use App\Entity\Users;
use App\Repository\CreditCardsRepository;
use App\Repository\StripeCustomerRepository;
use App\Service\StripeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class CreditCardController extends BaseController
{
  #[Route('/users/me/credit-cards', methods: ['GET'])]
  public function listCurrentUserCards(CreditCardsRepository $creditCardsRepository): Response
  {
    $user = $this->getUser();
    if (!$user instanceof Users) {
      throw new AccessDeniedHttpException('You must be logged in.');
    }

    $card =  $creditCardsRepository->findByUser($this->getUser());

    return $this->jsonapi($card);
  }

  #[Route('/credit-cards/{id}', methods: ['PATCH'])]
  public function edit(string $id, CreditCardsRepository $creditCardsRepository): Response
  {
    $existingCard = $creditCardsRepository->find($id);

    if (!$existingCard) {
      throw new NotFoundHttpException('Credit card not found.');
    }

    $user = $this->getUser();
    if ($existingCard->getUser() !== $user) {
      throw new AccessDeniedHttpException('You do not have permission to edit this card.');
    }

    $creditCard = $this->handleRequest(CreditCards::class);

    if ($creditCard->isIsDefault()) {
      $creditCardsRepository->uncheckedOtherDefaultCard($creditCard);
    }

    $this->em->flush();

    return $this->jsonapi($creditCard);
  }


  #[Route('/credit-cards/{id}', methods: ['DELETE'])]
  public function delete(
    string $id,
    CreditCardsRepository $creditCardsRepository,
    EntityManagerInterface $entityManager,
    StripeService $stripeService
  ): Response {
    $card = $creditCardsRepository->find($id);

    if (!$card) {
      throw new NotFoundHttpException('Credit card not found.');
    }

    $user = $this->getUser();
    if ($card->getUser() !== $user) {
      throw new AccessDeniedHttpException('You do not have permission to delete this card.');
    }

    $stripeService->deleteSource(
      $card->getStripeCustomer()->getProviderId(),
      $card->getProviderId()
    );

    $entityManager->remove($card);
    $entityManager->flush();

    return $this->jsonapi(null, Response::HTTP_NO_CONTENT);
  }


  #[Route('/api/credit-cards', methods: ['POST'])]
  public function add(
    StripeCustomerRepository $stripeCustomerRepository,
    StripeService $stripeService,
    EntityManagerInterface $em,
    CreditCardsRepository $creditCardsRepository,
  ) {
    $creditCard = $this->handleRequest(CreditCards::class);

    $user = $this->getUser();
    if (!$user instanceof Users) {
      throw new AccessDeniedHttpException('You must be logged in to add a credit card.');
    }

    // Find or create Stripe Customer
    $stripeCustomer = $stripeCustomerRepository->findOneBy([
      'user' => $user
    ]);

    if (!$stripeCustomer) {
      $customerData = $stripeService->createCustomer([
        'email' => $user->getEmail(),
        'name'  => $user->getFullName(),
      ]);

      $stripeCustomer = new StripeCustomer();
      $stripeCustomer
        ->setProviderId($customerData['id'])
        ->setUser($user);

      $this->em->persist($stripeCustomer);
    }

    // Create Source (Card) on Stripe
    $sourceData = $stripeService->createSource(
      $stripeCustomer->getProviderId(),
      ['source' => $creditCard->getToken()]
    );

    $creditCard
      ->setUser($user)
      ->setStripeCustomer($stripeCustomer)
      ->setProviderId($sourceData['id'])
      ->setBrand($sourceData['brand'])
      ->setLast4($sourceData['last4'])
      ->setExpMonth($sourceData['exp_month'])
      ->setExpYear($sourceData['exp_year']);

    // Set as default if user has no default card
    if (!$creditCardsRepository->hasDefaultCard($user)) {
      $creditCard->setIsDefault(true);
    }

    $this->em->persist($creditCard);
    $this->em->flush();

    return $this->jsonapi($creditCard, Response::HTTP_CREATED);
  }
}

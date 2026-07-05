<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\PaymentMethodsRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class PaymentMethodController extends BaseController
{
  #[Route('/payment-methods/me', methods: 'GET')]
  public function listByCurrentUser(PaymentMethodsRepository $paymentMethodsRepository): Response
  {
    $currentUser = $this->getUser();

    $paymentMethods = $paymentMethodsRepository->findBy(['user' => $currentUser]);

    return $this->jsonapi($paymentMethods);
  }
}

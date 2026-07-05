<?php

namespace App\Controller;

use App\Repository\OrderItemsRepository;
use App\Service\ShoppingSessionManager;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class OrderItemController extends BaseController
{
  #[Route('/order-items', methods: ['GET'])]
  public function list(OrderItemsRepository $orderItemsRepository, ShoppingSessionManager $shoppingSessionManager)
  {
    // $shoppingSession = $shoppingSessionManager->getCurrentSession();
    $orderItems = $orderItemsRepository->findBy([]);

    return $this->jsonapi($orderItems);
  }
}

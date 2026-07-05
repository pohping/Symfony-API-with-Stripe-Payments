<?php

namespace App\Controller;

use App\Entity\Orders;
use App\Entity\OrderItems;
use App\Entity\OrderStatus;
use App\Event\OrderCompletedEvent;
use App\Event\OrderPlacedEvent;
use App\Repository\OrdersRepository;
use App\Service\ShoppingSessionManager;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[Route('/api')]
class OrderController extends BaseController
{
  #[Route('/api/orders', methods: ['POST'])]
  public function new(
    ShoppingSessionManager $shoppingSessionManager,
    EventDispatcherInterface $eventDispatcher,
  ): Response {
    $shoppingSession = $shoppingSessionManager->getCurrentSession();

    if (!$shoppingSession || $shoppingSession->getCartItems()->isEmpty()) {
      throw new BadRequestHttpException('Your cart is empty.');
    }

    $order = $this->handleRequest(Orders::class);

    // Convert cart items to order items
    foreach ($shoppingSession->getCartItems() as $cartItem) {
      $product = $cartItem->getProduct();

      $orderItem = new OrderItems();
      $orderItem
        ->setProduct($product)
        ->setQuantity($cartItem->getQuantity())
        ->setUnitPrice($product->getDiscountedPrice());

      $order->addItem($orderItem);
    }

    $order
      ->setShippingFee($shoppingSession->getEstimatedShippingFee())
      ->setSubtotal($shoppingSession->getSubTotal())
      ->setTotal($shoppingSession->getTotal())
      ->setStatus(OrderStatus::CHECKOUT);

    // Manually set user if logged in
    if ($currentUser = $this->getUser()) {
      $order->setCustomer($currentUser);
    }

    $this->save($order);

    // Dispatch event
    $eventDispatcher->dispatch(new OrderPlacedEvent($order));

    $response = $this->jsonapi($order, Response::HTTP_CREATED);

    // Set order ID in cookie for later reference    
    $response->headers->setCookie(
      Cookie::create('order', json_encode(['id' => $order->getId()]), 0, '/')
    );

    return $response;
  }


  #[Route('/orders/me', methods: ['GET'])]
  public function listCurrentUserOrders(OrdersRepository $ordersRepository): Response
  {
    $user = $this->getUser();
    if (!$user) {
      throw new BadRequestHttpException('You must be logged in.');
    }

    $orders = $ordersRepository->findByUser($user);

    return $this->jsonapi($orders);
  }

  #[Route('/orders', methods: ['GET'])]
  public function list(OrdersRepository $ordersRepository): Response
  {
    // TODO: Restrict to admin only    
    $orders = $ordersRepository->findAll();

    return $this->jsonapi($orders);
  }

  #[Route('/api/orders/{id}', methods: ['GET'])]
  public function show(string $id, OrdersRepository $ordersRepository)
  {
    $order = $ordersRepository->find($id);

    if (!$order) {
      throw new NotFoundHttpException("Order with id {$id} not found.");
    }

    return $this->jsonapi($order);
  }

  #[Route('/orders/{id}', methods: ['PATCH'])]
  public function edit(string $id, EventDispatcherInterface $eventDispatcher): Response
  {
    $order = $this->handleRequest(Orders::class, ['admin:write']);

    if ($order->getId() !== (int)$id) {
      throw new BadRequestHttpException('ID mismatch.');
    }

    if ($order->getStatus() === OrderStatus::COMPLETED) {
      $eventDispatcher->dispatch(new OrderCompletedEvent($order));
    }

    $this->em->flush();

    return $this->jsonapi($order);
  }

  #[Route('/orders/count', methods: ['GET'])]
  public function countTotal(OrdersRepository $ordersRepository): Response
  {
    $totalOrders = $ordersRepository->countTotalOrders();

    return $this->jsonapi(
      null,
      Response::HTTP_OK,
      ['meta' => ['totalOrders' => $totalOrders]]
    );
  }

  #[Route('/order-by-cookie', methods: ['GET'])]
  public function getByCookie(Request $request, OrdersRepository $ordersRepository)
  {
    $cookieData = json_decode(
      $request->cookies->get('order', ''),
      true
    );

    if (empty($cookieData['id'])) {
      return $this->jsonapi(null);
    }

    $order = $ordersRepository->find($cookieData['id'] ?? null);


    return $this->jsonapi($order);
  }
}

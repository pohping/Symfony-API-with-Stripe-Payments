<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\CartItems;
use App\Repository\CartItemsRepository;
use App\Repository\ShoppingSessionRepository;
use App\Service\ShoppingSessionManager;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

#[Route('/api')]
class CartItemController extends BaseController
{
  #[Route('/users/me/cart-items', methods: ['POST'])]
  public function addToCart(ShoppingSessionManager $shoppingSessionManager, CartItemsRepository $cartItemsRepository): Response
  {
    $shoppingSession = $shoppingSessionManager->getCurrentSession() ?? $shoppingSessionManager->createNewSession();

    $cartItem = $this->handleRequest(CartItems::class, ['user:write']);

    $existingItem = $cartItemsRepository->findOneBy([
      'shoppingSession' => $shoppingSession,
      'product' => $cartItem->getProduct()
    ]);

    // Append quantity if exists
    if ($existingItem) {
      $existingItem->addQuantity($cartItem->getQuantity());
      $cartItem = $existingItem;
    } else {
      $cartItem->setShoppingSession($shoppingSession);
      $this->em->persist($cartItem);
    }

    if (!$cartItem->isStockSufficient()) {
      throw new UnprocessableEntityHttpException('Insufficient stock for this product.');
    }

    $this->em->flush();

    return $this->jsonapi($cartItem, Response::HTTP_CREATED);
  }


  #[Route('/users/me/cart-items', methods: ['GET'])]
  public function listCurrentUserCart(ShoppingSessionManager $shoppingSessionManager): Response
  {
    $shoppingSession = $shoppingSessionManager->getCurrentSession() ?? $shoppingSessionManager->createNewSession();

    return $this->jsonapi($shoppingSession->getCartItems());
  }

  #[Route('/api/cart-items/{id}', methods: ['PATCH'])]
  public function updateCart(string $id): Response
  {
    $cartItem = $this->handleRequest(CartItems::class);

    if (!$cartItem->getId() || (string)$cartItem->getId() !== $id) {
      throw new BadRequestHttpException('ID mismatch between URL and payload.');
    }

    if ($cartItem->getId() != $id) {
      throw new BadRequestHttpException("Url id {$id} does not match with content id {$cartItem->getId()}.");
    }

    if (!$cartItem->isOwner($this->getUser())) {
      throw new AccessDeniedHttpException('You do not have permission to modify this cart item.');
    }

    if (!$cartItem->isStockSufficient()) {
      throw new UnprocessableEntityHttpException('Insufficient stock.');
    }

    $this->update($cartItem);

    return $this->jsonapi($cartItem);
  }

  #[Route('/shopping-session/{id}/cart-items', methods: ['GET'])]
  public function listBySession(
    string $id,
    ShoppingSessionRepository $shoppingSessionRepository
  ): Response {
    $shoppingSession = $shoppingSessionRepository->find($id);

    if (!$shoppingSession) {
      throw new NotFoundHttpException("Shopping session with {$id} not found.");
    }

    if ($shoppingSession->getUser() !== $this->getUser()) {
      throw new AccessDeniedHttpException('You do not have permission to view this shopping session.');
    }

    return $this->jsonapi($shoppingSession->getCartItems());
  }

  #[Route('/api/cart-items/{id}', methods: ['DELETE'])]
  public function delete(
    string $id,
    CartItemsRepository $cartItemsRepository
  ): Response {
    $cartItem = $cartItemsRepository->find($id);

    if (!$cartItem) {
      throw new NotFoundHttpException("Cart item with id {$id} not found.");
    }

    if (!$cartItem->isOwner($this->getUser())) {
      throw new AccessDeniedHttpException('You do not have permission to delete this cart item.');
    }

    $this->em->remove($cartItem);
    $this->em->flush();

    return $this->jsonapi(null, Response::HTTP_NO_CONTENT);
  }
}

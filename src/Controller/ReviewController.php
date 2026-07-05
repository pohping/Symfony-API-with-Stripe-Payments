<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Reviews;
use App\Repository\OrdersRepository;
use App\Repository\ProductsRepository;
use App\Repository\ReviewsRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class ReviewController extends BaseController
{
  #[Route('/orders/{id}/reviews', methods: ['GET'])]
  public function listByOrder(string $id, OrdersRepository $ordersRepository, ReviewsRepository $reviewsRepository)
  {
    $order = $ordersRepository->find($id);

    if (!$order) {
      throw new NotFoundHttpException('Order not found.');
    }

    $reviews = $reviewsRepository->findByOrder($order);

    return $this->jsonapi($reviews);
  }

  #[Route('/products/{id}/reviews/me', methods: ['GET'])]
  public function showCurrentUserReview(string $id, ReviewsRepository $reviewsRepository, ProductsRepository $productsRepository): Response
  {
    $product = $productsRepository->find($id);

    if (!$product) {
      throw new NotFoundHttpException('Product not found.');
    }

    $review = $reviewsRepository->findOneBy([
      'user' => $this->getUser(),
      'product' => $product
    ]);

    return $this->jsonapi($review);
  }

  #[Route('/api/products/{id}/reviews', methods: ['POST'])]
  public function create(
    string $id,
    ReviewsRepository $reviewsRepository,
    ProductsRepository  $productsRepository
  ): Response {
    $review = $this->handleRequest(Reviews::class);

    $product = $productsRepository->find($id);

    if (!$product) {
      throw new NotFoundHttpException('Product not found.');
    }

    // Find unpublished review template (created after order completion)
    $reviewTemplate = $reviewsRepository->findOneBy([
      'user' => $this->getUser(),
      'product' => $product,
      'isPublished' => false
    ]);

    if (!$reviewTemplate) {
      throw new BadRequestHttpException('You are not allowed to leave a review for this product.');
    }

    $reviewTemplate
      ->setContent($review->getContent())
      ->setRating($review->getRating())
      ->setIsPublished(true);


    $this->em->flush();

    return $this->jsonapi($reviewTemplate, Response::HTTP_CREATED);
  }

  #[Route('/products/{id}/reviews', methods: ['GET'])]
  public function listByProduct(string $id, ProductsRepository $productsRepository, ReviewsRepository $reviewsRepository): Response
  {
    $product = $productsRepository->find($id);

    if (!$product) {
      throw new NotFoundHttpException('Product not found.');
    }

    $reviews = $reviewsRepository->findByProduct($product);
    $meta = $reviewsRepository->getMetaByProduct($product);

    return $this->jsonapi($reviews, Response::HTTP_OK, ['meta' => $meta]);
  }

  #[Route('/reviews/{id}', methods: ['PATCH'])]
  public function edit(string $id, ReviewsRepository $reviewsRepository): Response
  {
    $review = $this->handleRequest(Reviews::class);

    $existingReview = $reviewsRepository->find($id);

    if (!$existingReview) {
      throw new NotFoundHttpException('Review not found.');
    }

    if ($review->getId() !== (int)$id) {
      throw new BadRequestHttpException('ID mismatch between URL and payload.');
    }

    if ($existingReview->isExpired()) {
      throw new UnprocessableEntityHttpException('You can no longer edit this review (15 days limit).');
    }

    $this->em->flush();

    return $this->jsonapi($review);
  }

  #[Route('/api/users/me/reviews', methods: 'GET')]
  public function listByCurrentCustomer(ReviewsRepository $reviewsRepository)
  {
    $reviews = $reviewsRepository->findBy(['user' => $this->getUser()]);

    return $this->response($reviews);
  }
}

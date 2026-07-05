<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Products;
use App\Repository\ProductsRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class ProductController extends BaseController
{
  #[Route('/api/products', methods: ['GET'])]
  public function list(
    ProductsRepository $productsRepository,
  ): Response {

    $meta = [];
    $data = $productsRepository->search($meta);

    return $this->jsonapi($data, Response::HTTP_OK, ['meta' => $meta]);
  }

  #[Route('/products', methods: ['POST'])]
  public function create(): Response
  {
    $product = $this->handleRequest(Products::class, ['admin:write']);

    $this->save($product);

    return $this->jsonapi($product);
  }

  #[Route('/products/{id}', methods: ['PATCH'])]
  public function edit(string $id): Response
  {
    $product = $this->handleRequest(Products::class, ['admin:write']);

    if ($product->getId() !== (int)$id) {
      throw new BadRequestHttpException('ID mismatch between URL and payload.');
    }

    $this->update($product);

    return $this->jsonapi($product);
  }

  #[Route('/products/{id}', methods: ['DELETE'])]
  public function delete(string $id, ProductsRepository $productsRepository)
  {
    $product = $productsRepository->find($id);

    if (!$product) {
      throw new NotFoundHttpException('Product not found.');
    }

    $this->em->remove($product);
    $this->em->flush();

    return $this->response(null, 201);
  }


  #[Route(path: '/products/{id}', methods: ['GET'])]
  public function show(string $id, ProductsRepository $productsRepository): Response
  {
    $product = $productsRepository->findById($id);

    if (!$product) {
      throw new NotFoundHttpException('Product not found.');
    }

    return $this->jsonapi($product);
  }

  #[Route('/api/products/{slug}', methods: ['GET'])]
  public function showBySlug(string $slug, ProductsRepository $productsRepository)
  {
    $product = $productsRepository->findOneBy(['slug' => $slug]);

    if (!$product) {
      throw new NotFoundHttpException("Product with slug '{$slug}' not found.");
    }

    return $this->jsonapi($product);
  }
}

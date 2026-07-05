<?php

namespace App\Controller;

use App\Entity\Categories;
use App\Repository\CategoriesRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class CategoryController extends BaseController
{
  #[Route('/categories', methods: ['POST'])]
  public function create(): Response
  {
    $category = $this->handleRequest(Categories::class, ['admin:write']);

    $this->save($category);

    return $this->response($category);
  }

  #[Route('/categories/{slug}', methods: ['GET'])]
  public function showBySlug(string $slug, CategoriesRepository $categoriesRepository): Response
  {
    $category = $categoriesRepository->findOneBy(['slug' => $slug]);

    if (!$category) {
      throw new NotFoundHttpException("Category with slug '{$slug}' not found.");
    }

    return $this->jsonapi($category);
  }

  #[Route('/categories', methods: ['GET'])]
  public function list(CategoriesRepository $categoriesRepository): Response
  {
    $categories = $categoriesRepository->findByApi();
    return $this->jsonapi($categories);
  }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Options;
use App\Repository\CategoriesRepository;
use App\Repository\OptionsRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class OptionController extends BaseController
{
  #[Route('/options', methods: ['POST'])]
  public function create(): Response
  {
    $option = $this->handleRequest(Options::class, ['admin:write']);

    $this->save($option);

    return $this->jsonapi($option, Response::HTTP_CREATED);
  }

  #[Route('/categories/{id}/options', methods: ['GET'])]
  public function listByCategory(
    string $id,
    CategoriesRepository $categoriesRepository,
    OptionsRepository $optionsRepository
  ): Response {
    $category = $categoriesRepository->find($id);

    if (!$category) {
      throw new NotFoundHttpException("Category with id {$id} not found.");
    }

    $options = $optionsRepository->findBy(['category' => $category]);

    return $this->jsonapi($options);
  }

  #[Route('/options', methods: ['GET'])]
  public function listByApi(OptionsRepository $optionsRepository): Response
  {
    $options = $optionsRepository->findByApi();

    return $this->jsonapi($options);
  }

  #[Route('/options/{id}', methods: ['GET'])]
  public function show(string $id, OptionsRepository $optionsRepository)
  {
    $option = $optionsRepository->find($id);

    if (!$option) {
      throw new NotFoundHttpException("Option with id {$id} not found.");
    }

    return $this->jsonapi($option);
  }
}

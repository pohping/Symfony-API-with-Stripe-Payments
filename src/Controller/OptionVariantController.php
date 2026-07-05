<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\OptionVariants;
use App\Repository\OptionVariantsRepository;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class OptionVariantController extends BaseController
{
  #[Route('/option-variants', methods: ['POST'])]
  public function create()
  {
    $variant = $this->handleRequest(OptionVariants::class, ['admin:write']);
    $this->save($variant);

    return $this->jsonapi($variant);
  }

  #[Route('/option-variants', methods: ['GET'])]
  public function list(OptionVariantsRepository  $optionVariantsRepository)
  {
    $variants = $optionVariantsRepository->findAll();

    return $this->jsonapi($variants);
  }
}

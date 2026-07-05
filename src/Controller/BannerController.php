<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Banners;
use App\Repository\BannersRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class BannerController extends BaseController
{
  #[Route('/banners', methods: 'GET')]
  public function list(BannersRepository $bannersRepository): Response
  {
    $banners = $bannersRepository->findAll();

    return $this->response($banners);
  }

  #[Route('/banners/{id}', methods: ['GET'])]
  public function show(string $id, BannersRepository $bannersRepository): Response
  {
    $banner = $bannersRepository->find($id);

    if (!$banner) {
      throw new NotFoundHttpException("Banner with id {$id} not found.");
    }

    return $this->jsonapi($banner);
  }

  #[Route('/banners', methods: ['POST'])]
  public function create(): Response
  {
    $banner = $this->handleRequest(Banners::class, ['admin:write']);

    $this->em->persist($banner);
    $this->em->flush();

    return $this->jsonapi($banner, Response::HTTP_CREATED);
  }

  #[Route('/banners/{id}', methods: 'PATCH')]
  public function edit(string $id, BannersRepository $bannersRepository, EntityManagerInterface $em): Response
  {
    $existingBanner = $bannersRepository->find($id);

    if (!$existingBanner) {
      throw new NotFoundHttpException("Banner with id {$id} not found.");
    }

    $banner = $this->handleRequest(Banners::class, ['admin:write']);

    // Ensure the ID in payload matches the route
    if ((string)$banner->getId() !== $id) {
      throw new BadRequestHttpException('ID in payload does not match route ID.');
    }

    $em->flush();

    return $this->jsonapi($banner);
  }


  #[Route('/banners/{id}', methods: 'DELETE')]
  public function delete(string $id, BannersRepository $bannersRepository)
  {
    $banner = $bannersRepository->find($id);

    if (!$banner) {
      throw new NotFoundHttpException("Banner with id {$id} not found.");
    }

    $this->em->remove($banner);
    $this->em->flush();

    return $this->jsonapi(null, Response::HTTP_NO_CONTENT);
  }
}

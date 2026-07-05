<?php

namespace App\Controller;

use App\Controller\BaseController;
use App\Entity\Images;
use App\Entity\Users;
use App\Repository\UsersRepository;
use App\Service\ImageUploader;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

#[Route('/api')]
final class UserController extends BaseController
{
  #[Route('/users', methods: ['POST'])]
  public function create(UsersRepository $usersRepository): Response
  {
    /** @var Users $user */
    $user = $this->handleRequest(Users::class, ['user:write']);

    if (empty($user->getEmail())) {
      throw new NotFoundHttpException('Email is required.');
    }

    if ($usersRepository->findOneBy(['email' => $user->getEmail()])) {
      throw new ConflictHttpException('User with this email already exists.');
    }

    $this->em->persist($user);
    $this->em->flush();

    return $this->response($user, 201);
  }

  #[Route('/users/me', methods: ['GET'])]
  public function getCurrentUser(): Response
  {
    $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

    $user = $this->getUser();

    return $this->response($user);
  }

  #[Route('/users/me', methods: ['PATCH'])]
  public function edit(ImageUploader $imageUploader): Response
  {
    $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

    /** @var Users $user */
    $user = $this->handleRequest(Users::class, [
      AbstractNormalizer::OBJECT_TO_POPULATE => $this->getUser(),
      'user:write'
    ]);

    // Handle avatar upload if provided
    $avatar = $user->getAvatar();
    if ($avatar && $encodedData = $avatar->getEncodedData()) {
      $uploadResult = $imageUploader->upload($encodedData);

      $image = new Images();
      $image
        ->setPublicKey($uploadResult['public_key'])
        ->setSrc($uploadResult['url']);

      $user->setAvatar($image);
    }

    $this->em->flush();

    return $this->response($user);
  }
}

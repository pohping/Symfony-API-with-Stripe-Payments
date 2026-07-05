<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Images;
use App\Service\ImageUploader;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class ImageController extends BaseController
{
  #[Route('/images', methods: 'POST')]
  public function uploadSingle(Request $request, ImageUploader $imageUploader): Response
  {
    /** @var UploadedFile|null $file */
    $file = $request->files->all()['image'] ?? null;

    if (!$file) {
      throw new BadRequestHttpException('No image file provided.');
    }

    $this->validateImageFile($file);

    $uploadData = $imageUploader->upload($file);

    $image = new Images();
    $image
      ->setPublicKey($uploadData['public_key'])
      ->setSrc($uploadData['url']);

    $this->em->persist($image);
    $this->em->flush();

    return $this->jsonapi($image, Response::HTTP_CREATED);
  }

  #[Route('/images/batch', methods: ['POST'])]
  public function uploadBatch(Request $request, ImageUploader $imageUploader)
  {
    /** @var UploadedFile[]|null $files */
    $files = $request->files->all()['image'] ?? null;

    if (empty($files) || !is_array($files)) {
      throw new BadRequestHttpException('No images provided for batch upload.');
    }

    if (count($files) > 10) { // Optional: limit batch size
      throw new BadRequestHttpException('Maximum 10 images allowed per request.');
    }

    $imageCollection = new ArrayCollection();

    /** Handle batch upload */
    foreach ($files as $file) {
      $this->validateImageFile($file);

      $uploadData = $imageUploader->upload($file);

      $image = new Images();
      $image
        ->setPublicKey($uploadData['public_key'])
        ->setSrc($uploadData['url']);

      $this->em->persist($image);
      $imageCollection->add($image);
    }

    $this->em->flush();

    return $this->jsonapi($imageCollection, 201);
  }


  private function validateImageFile(UploadedFile $file): void
  {
    if (!$file->isValid()) {
      throw new BadRequestHttpException('Invalid file upload.');
    }

    if (!str_starts_with($file->getMimeType() ?? '', 'image/')) {
      throw new BadRequestHttpException('Only image files are allowed.');
    }

    // Optional: size limit (e.g., 5MB)
    if ($file->getSize() > 5 * 1024 * 1024) {
      throw new BadRequestHttpException('Image size must be less than 5MB.');
    }
  }
}

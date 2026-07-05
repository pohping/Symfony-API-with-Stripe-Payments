<?php

declare(strict_types=1);

namespace App\Service;

use Cloudinary\Cloudinary;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Uid\Uuid;

final class ImageUploader
{
  private readonly Cloudinary $cloudinary;

  public function __construct(string $cloudinaryUrl)
  {
    $this->cloudinary = new Cloudinary($cloudinaryUrl);
  }

  /**
   * Upload single or multiple images
   *
   * @param UploadedFile|array<UploadedFile> $file
   * @return array<string, mixed>
   */
  public function upload(UploadedFile|array $file): array
  {
    if (is_array($file)) {
      return array_map([$this, 'uploadSingle'], $file);
    }

    return $this->uploadSingle($file);
  }

  /**
   * Upload a single image
   */
  private function uploadSingle(UploadedFile $file): array
  {
    $this->validateFile($file);

    $publicId = Uuid::v4()->toRfc4122();

    try {
      $result = $this->cloudinary->uploadApi()->upload($file->getRealPath(), [
        'public_id' => $publicId,
        'resource_type' => 'auto',
        'folder' => 'uploads', // optional: organize in folders
      ]);

      return [
        'public_key' => $result['public_id'],
        'url' => $result['secure_url'] ?? $result['url'],
        'width' => $result['width'] ?? null,
        'height' => $result['height'] ?? null,
      ];
    } catch (\Exception $e) {
      throw new BadRequestHttpException('Failed to upload image: ' . $e->getMessage());
    }
  }

  private function validateFile(UploadedFile $file): void
  {
    if (!$file->isValid()) {
      throw new BadRequestHttpException('Invalid file upload.');
    }

    if (!str_starts_with($file->getMimeType() ?? '', 'image/')) {
      throw new BadRequestHttpException('Only image files are allowed.');
    }

    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file->getSize() > $maxSize) {
      throw new BadRequestHttpException('Image size must not exceed 5MB.');
    }
  }
}

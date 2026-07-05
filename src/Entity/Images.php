<?php

namespace App\Entity;

use App\Repository\ImagesRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ImagesRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Images
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;

  #[ORM\Column(length: 80)]
  private ?string $publicKey = null;

  #[ORM\Column(length: 255)]
  #[Groups(['user:read'])]
  private ?string $src = null;

  private ?string $encodedData = null;

  public function __construct() {}

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getPublicKey(): ?string
  {
    return $this->publicKey;
  }

  public function setPublicKey(string $publicKey): self
  {
    $this->publicKey = $publicKey;

    return $this;
  }

  public function getSrc(): ?string
  {
    return $this->src;
  }

  public function setSrc(string $src): self
  {
    $this->src = $src;

    return $this;
  }

  public function setEncodedData(?string $data)
  {
    $this->encodedData = $data;

    return $this;
  }

  public function getEncodedData(): ?string
  {
    return $this->encodedData;
  }
}

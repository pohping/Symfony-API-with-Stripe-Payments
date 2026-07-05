<?php

namespace App\Entity;

use App\Repository\BannersRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: BannersRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Banners
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups(['admin:write', 'user:read'])]
  private ?int $id = null;

  #[ORM\OneToOne(cascade: ['persist', 'remove'])]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['admin:write', 'user:read'])]
  private ?Images $image = null;

  #[ORM\Column(length: 255)]
  #[Groups(['admin:write', 'user:read'])]
  private ?string $url = null;

  #[ORM\Column(length: 255)]
  #[Groups(['admin:write', 'user:read'])]
  private ?string $description = null;

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getImage(): ?Images
  {
    return $this->image;
  }

  public function setImage(Images $image): static
  {
    $this->image = $image;

    return $this;
  }

  public function getUrl(): ?string
  {
    return $this->url;
  }

  public function setUrl(string $url): static
  {
    $this->url = $url;

    return $this;
  }

  public function getDescription(): ?string
  {
    return $this->description;
  }

  public function setDescription(string $description): static
  {
    $this->description = $description;

    return $this;
  }
}

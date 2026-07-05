<?php

namespace App\Entity;

use App\Repository\CartsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: CartsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Carts
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: "integer")]
  #[Groups(["user:read"])]
  private ?int $id = null;

  #[ORM\ManyToOne(targetEntity: Users::class)]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(["user:read"])]
  private ?Users $user = null;

  #[ORM\ManyToOne(targetEntity: Addresses::class)]
  #[ORM\JoinColumn]
  #[Groups(["user:read"])]
  private ?Addresses $address = null;

  public function __construct() {}

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getUser(): ?Users
  {
    return $this->user;
  }

  public function setUser(?Users $user): self
  {
    $this->user = $user;

    return $this;
  }

  public function getAddress(): ?Addresses
  {
    return $this->address;
  }

  public function setAddress(?Addresses $address): self
  {
    $this->address = $address;

    return $this;
  }
}

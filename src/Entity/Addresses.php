<?php

namespace App\Entity;

use App\Repository\AddressesRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: AddressesRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Addresses
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups(['user:read'])]
  private ?string $id = null;

  #[ORM\Column(type: 'string', length: 15, nullable: true)]
  #[Groups(['user:read', 'user:write'])]
  private ?string $phone = null;

  #[ORM\Column(type: 'string', length: 50)]
  #[Groups(['user:read', 'user:write'])]
  private ?string $street = null;

  #[ORM\Column(type: 'string', length: 50)]
  #[Groups(['user:read', 'user:write'])]
  private ?string $city = null;

  #[ORM\Column(type: 'string', length: 20)]
  #[Groups(['user:read', 'user:write'])]
  private ?string $postcode = null;

  #[ORM\Column(length: 180)]
  #[Groups(['user:read', 'user:write'])]
  private ?string $fullName = null;

  #[ORM\Column]
  #[Groups(['user:read', 'user:write'])]
  private ?bool $active = null;

  #[ORM\Column]
  #[Groups(['user:read', 'user:write'])]
  private ?bool $isDefault = false;

  #[ORM\ManyToOne(inversedBy: 'addresses')]
  private ?Users $user = null;

  public function __construct()
  {
    $this->active = false;
    $this->isDefault = false;
  }

  public function setId(?int $id): self
  {
    $this->id = $id;
    return $this;
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getPhone(): ?string
  {
    return $this->phone;
  }

  public function setPhone(string $phone): self
  {
    $this->phone = $phone;

    return $this;
  }

  public function getStreet(): ?string
  {
    return $this->street;
  }

  public function setStreet(string $street): self
  {
    $this->street = $street;

    return $this;
  }

  public function getCity(): ?string
  {
    return $this->city;
  }

  public function setCity(string $city): self
  {
    $this->city = $city;

    return $this;
  }

  public function getPostcode(): ?string
  {
    return $this->postcode;
  }

  public function setPostcode(string $postcode): self
  {
    $this->postcode = $postcode;

    return $this;
  }

  public function getFullName(): ?string
  {
    return $this->fullName;
  }

  public function setFullName(string $fullName): static
  {
    $this->fullName = $fullName;

    return $this;
  }

  public function isActive(): ?bool
  {
    return $this->active;
  }

  public function setActive(bool $active): static
  {
    $this->active = $active;

    return $this;
  }

  public function __clone()
  {
    $this->id = null;
  }

  public function isDefault(): ?bool
  {
    return $this->isDefault;
  }

  public function setIsDefault(bool $isDefault): static
  {
    $this->isDefault = $isDefault;

    return $this;
  }

  public function getUser(): ?Users
  {
    return $this->user;
  }

  public function setUser(?Users $user): static
  {
    $this->user = $user;

    return $this;
  }
}

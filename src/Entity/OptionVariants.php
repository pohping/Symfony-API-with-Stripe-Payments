<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\OptionVariantsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: OptionVariantsRepository::class)]
class OptionVariants
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups("user:read")]
  private ?int $id = null;

  #[ORM\ManyToOne(inversedBy: "variants")]
  #[Groups(["user:read", "admin:write"])]
  #[ORM\JoinColumn(nullable: false)]
  private ?Options $option = null;

  #[ORM\Column(length: 180)]
  #[Groups(["user:read", "admin:write"])]
  private ?string $value = null;

  #[ORM\ManyToMany(targetEntity: Products::class, inversedBy: "optionVariants")]
  private Collection $products;

  public function __construct()
  {
    $this->products = new ArrayCollection();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getOption(): ?Options
  {
    return $this->option;
  }

  public function setOption(?Options $option): self
  {
    $this->option = $option;

    return $this;
  }

  public function getValue(): ?string
  {
    return $this->value;
  }

  public function setValue(string $value): self
  {
    $this->value = $value;

    return $this;
  }

  /**
   * @return Collection<int, Products>
   */
  public function getProducts(): Collection
  {
    return $this->products;
  }

  public function addProduct(Products $product): self
  {
    if (!$this->products->contains($product)) {
      $this->products->add($product);
    }

    return $this;
  }

  public function removeProduct(Products $product): self
  {
    $this->products->removeElement($product);

    return $this;
  }
}

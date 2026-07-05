<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use App\Repository\BrandsRepository;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: BrandsRepository::class)]
class Brands
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups(["user:read"])]
  private ?int $id = null;

  #[ORM\OneToMany(mappedBy: "brand", targetEntity: Products::class)]
  private Collection $products;

  #[ORM\Column(length: 75)]
  #[Groups(["user:read"])]
  private ?string $title = null;

  #[ORM\Column(length: 100)]
  #[Groups(["user:read"])]
  private ?string $metaTitle = null;

  #[ORM\Column(length: 100)]
  #[Groups(["user:read"])]
  private ?string $slug = null;

  public function __construct()
  {
    $this->products = new ArrayCollection();
  }

  public function getId(): ?int
  {
    return $this->id;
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
      $product->setBrand($this);
    }

    return $this;
  }

  public function removeProduct(Products $product): self
  {
    if ($this->products->removeElement($product)) {
      if ($product->getBrand() === $this) {
        $product->setBrand(null);
      }
    }

    return $this;
  }

  public function getTitle(): ?string
  {
    return $this->title;
  }

  public function setTitle(string $title): self
  {
    $this->title = $title;
    return $this;
  }

  public function getMetaTitle(): ?string
  {
    return $this->metaTitle;
  }

  public function setMetaTitle(string $metaTitle): self
  {
    $this->metaTitle = $metaTitle;
    return $this;
  }

  public function getSlug(): ?string
  {
    return $this->slug;
  }

  public function setSlug(string $slug): self
  {
    $this->slug = $slug;
    return $this;
  }
}

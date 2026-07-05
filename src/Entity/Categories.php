<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\CategoriesRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: CategoriesRepository::class)]
class Categories
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups(['user:read', 'attributes:user:read'])]
  private ?int $id = null;

  #[ORM\OneToMany(mappedBy: 'category', targetEntity: Products::class)]
  #[Groups(['user:read'])]
  private ?Collection $products = null;

  #[ORM\ManyToOne(targetEntity: self::class)]
  private ?self $parent = null;

  #[ORM\Column(type: 'string', length: 75)]
  #[Groups(['user:read', 'admin:write', 'attributes:user:read'])]
  private ?string $name = null;

  #[
    ORM\OneToMany(
      mappedBy: 'category',
      targetEntity: Options::class,
      orphanRemoval: true
    )
  ]
  #[Groups(['user:read', 'attributes:user:read'])]
  private Collection $options;

  #[ORM\ManyToOne]
  #[Groups(['user:read', 'admin:write', 'attributes:user:read'])]
  private ?Images $thumbnail = null;


  public function __construct()
  {
    $this->options = new ArrayCollection();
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
      $this->products[] = $product;
      $product->setCategory($this);
    }

    return $this;
  }

  public function removeProduct(Products $product): self
  {
    if ($this->products->removeElement($product)) {
      // set the owning side to null (unless already changed)
      if ($product->getCategory() === $this) {
        $product->setCategory(null);
      }
    }

    return $this;
  }

  public function getParent(): ?self
  {
    return $this->parent;
  }

  public function setParent(?self $parent): self
  {
    $this->parent = $parent;

    return $this;
  }

  public function getName(): ?string
  {
    return $this->name;
  }

  public function setName(string $name): self
  {
    $this->name = $name;

    return $this;
  }


  /**
   * @return Collection<int, Options>
   */
  public function getOptions(): Collection
  {
    return $this->options;
  }

  public function addOption(Options $option): self
  {
    if (!$this->options->contains($option)) {
      $this->options->add($option);
      $option->setCategory($this);
    }

    return $this;
  }

  public function removeOption(Options $option): self
  {
    if ($this->options->removeElement($option)) {
      // set the owning side to null (unless already changed)
      if ($option->getCategory() === $this) {
        $option->setCategory(null);
      }
    }

    return $this;
  }

  public function getThumbnail(): ?Images
  {
    return $this->thumbnail;
  }

  public function setThumbnail(?Images $thumbnail): static
  {
    $this->thumbnail = $thumbnail;

    return $this;
  }
}

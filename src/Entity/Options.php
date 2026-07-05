<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\OptionsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: OptionsRepository::class)]
class Options
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups('user:read')]
  private ?int $id = null;

  #[ORM\Column(length: 180)]
  #[Groups(['user:read', 'admin:write'])]
  private ?string $name = null;

  #[
    ORM\OneToMany(
      mappedBy: 'option',
      targetEntity: OptionVariants::class,
      orphanRemoval: true
    )
  ]
  #[Groups('user:read')]
  private Collection $variants;

  #[ORM\ManyToOne(inversedBy: 'options')]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['admin:write'])]
  private ?Categories $category = null;

  public function __construct()
  {
    $this->variants = new ArrayCollection();
  }

  public function getId(): ?int
  {
    return $this->id;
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
   * @return Collection<int, OptionVariants>
   */
  public function getVariants(): Collection
  {
    return $this->variants;
  }

  public function addVariant(OptionVariants $variant): self
  {
    if (!$this->variants->contains($variant)) {
      $this->variants->add($variant);
      $variant->setOption($this);
    }

    return $this;
  }

  public function removeVariant(OptionVariants $variant): self
  {
    if ($this->variants->removeElement($variant)) {
      // set the owning side to null (unless already changed)
      if ($variant->getOption() === $this) {
        $variant->setOption(null);
      }
    }

    return $this;
  }

  public function getCategory(): ?Categories
  {
    return $this->category;
  }

  public function setCategory(?Categories $category): self
  {
    $this->category = $category;

    return $this;
  }
}

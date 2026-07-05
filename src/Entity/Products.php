<?php

declare(strict_types=1);

namespace App\Entity;

use App\Attributes\Link;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\ProductsRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Types\Types;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductsRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[Link(route: 'app_product_show', name: 'self', params: ['id' => 'id'])]
class Products
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups(['user:read'])]
  private ?int $id = null;

  #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
  #[Groups(['user:read', 'admin:write'])]
  #[Assert\NotBlank(message: 'List price cannot be empty.')]
  #[Assert\Type(type: 'float')]
  #[Assert\GreaterThanOrEqual(value: 0)]
  private ?string $price = null;

  #[ORM\Column(type: 'smallint')]
  #[Groups(['user:read', 'admin:write'])]
  #[Assert\NotBlank(message: 'Product quantity cannot be empty.')]
  #[Assert\Type(type: 'integer')]
  #[Assert\GreaterThanOrEqual(value: 0)]
  private ?int $stock = null;

  #[ORM\Column(type: 'string', length: 100)]
  #[Groups(['user:read', 'admin:write'])]
  #[Assert\NotBlank(message: 'Product SKU cannot be empty.')]
  #[Assert\Length(min: 3, max: 24)]
  private ?string $sku = null;

  #[ORM\ManyToOne(targetEntity: Categories::class, inversedBy: 'products')]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read', 'admin:write'])]
  private ?Categories $category = null;

  #[ORM\ManyToOne(targetEntity: Brands::class, inversedBy: 'products')]
  #[ORM\JoinColumn(nullable: true)]
  #[Groups(['user:read', 'admin:write'])]
  private ?Brands $brand = null;

  #[ORM\OneToMany(mappedBy: 'product', targetEntity: Reviews::class)]
  #[Groups(['user:read'])]
  private ?Collection $reviews = null;

  #[ORM\Column(type: 'string', length: 75)]
  #[Groups(['user:read', 'admin:write'])]
  #[Assert\NotBlank(message: 'Product title cannot be empty.')]
  #[Assert\Length(min: 3, max: 75)]
  private ?string $title = null;

  #[ORM\Column(type: 'string', length: 100, unique: true)]
  #[Groups(['user:read', 'admin:write'])]
  #[Assert\NotBlank(message: 'Product slug cannot be empty.')]
  #[Assert\Length(min: 3, max: 100)]
  private ?string $slug = null;

  #[ORM\ManyToMany(targetEntity: Images::class, inversedBy: 'products')]
  #[Groups(['user:read', 'admin:write'])]
  private Collection $galleries;

  #[ORM\ManyToOne(cascade: ['persist'])]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read', 'admin:write'])]
  private ?Images $thumbnail = null;

  #[ORM\ManyToMany(targetEntity: OptionVariants::class, mappedBy: 'products')]
  #[Groups(['user:read', 'admin:write'])]
  private Collection $optionVariants;

  #[ORM\OneToOne(inversedBy: 'product', cascade: ['persist', 'remove'])]
  #[Groups(['user:read'])]
  private ?Discounts $discount = null;

  #[ORM\OneToMany(mappedBy: 'product', targetEntity: Ratings::class)]
  private Collection $ratings;

  #[ORM\Column(type: Types::TEXT)]
  #[Groups(['user:read', 'admin:write'])]
  private ?string $description = null;

  #[ORM\Column]
  #[Groups(['user:read', 'admin:write'])]
  private array $information = [];

  public function __construct()
  {
    $this->reviews = new ArrayCollection();
    $this->galleries = new ArrayCollection();
    $this->optionVariants = new ArrayCollection();
    $this->ratings = new ArrayCollection();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getPrice(): ?string
  {
    return $this->price;
  }

  public function setPrice(string $price): self
  {
    $this->price = $price;

    return $this;
  }

  public function getStock(): ?int
  {
    return $this->stock;
  }

  public function setStock(int $stock): self
  {
    $this->stock = $stock;

    return $this;
  }

  public function deductStock(int $stock)
  {
    $deductedStock = $this->stock - $stock;

    if ($deductedStock < 0) {
      throw new \UnexpectedValueException(
        'Product stock is insufficient.'
      );
    }

    $this->stock = $deductedStock;

    return $this;
  }

  public function getSku(): ?string
  {
    return $this->sku;
  }

  public function setSku(string $sku): self
  {
    $this->sku = $sku;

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

  public function getBrand(): ?Brands
  {
    return $this->brand;
  }

  public function setBrand(?Brands $brand): self
  {
    $this->brand = $brand;

    return $this;
  }

  /**
   * @return Collection<int, Reviews>
   */
  public function getReviews(): Collection
  {
    return $this->reviews;
  }

  public function addReview(Reviews $review): self
  {
    if (!$this->reviews->contains($review)) {
      $this->reviews[] = $review;
      $review->setProduct($this);
    }

    return $this;
  }

  public function removeReview(Reviews $review): self
  {
    if ($this->reviews->removeElement($review)) {
      // set the owning side to null (unless already changed)
      if ($review->getProduct() === $this) {
        $review->setProduct(null);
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

  public function getSlug(): ?string
  {
    return $this->slug;
  }

  public function setSlug(string $slug): self
  {
    $this->slug = $slug;

    return $this;
  }


  /**
   * @return Collection<int, Images>
   */
  public function getGalleries(): Collection
  {
    return $this->galleries;
  }

  public function addGallery(Images $gallery): self
  {
    if (!$this->galleries->contains(element: $gallery)) {
      $this->galleries->add($gallery);
    }

    return $this;
  }

  public function removeGallery(Images $gallery): self
  {
    $this->galleries->removeElement($gallery);

    return $this;
  }

  public function getThumbnail(): ?Images
  {
    return $this->thumbnail;
  }

  public function setThumbnail(?Images $thumbnail): self
  {
    $this->thumbnail = $thumbnail;

    return $this;
  }

  /**
   * @return Collection<int, OptionVariants>
   */
  public function getOptionVariants(): Collection
  {
    return $this->optionVariants;
  }

  public function addOptionVariant(OptionVariants $optionVariant): self
  {
    if (!$this->optionVariants->contains($optionVariant)) {
      $this->optionVariants->add($optionVariant);
      $optionVariant->addProduct($this);
    }

    return $this;
  }

  public function removeOptionVariant(OptionVariants $optionVariant): self
  {
    if ($this->optionVariants->removeElement($optionVariant)) {
      $optionVariant->removeProduct($this);
    }

    return $this;
  }

  public function getDiscount(): ?Discounts
  {
    return $this->discount;
  }

  public function setDiscount(?Discounts $discount): self
  {
    $this->discount = $discount;

    return $this;
  }

  public function getDiscountedPrice(): string
  {
    if (null === $this->discount) {
      return $this->price;
    }

    return bcdiv(
      bcmul('100', (string)(100 - $this->discount->getDiscountPercent()), 2),
      '100',
      2
    );
  }

  /**
   * @return Collection<int, Ratings>
   */
  public function getRatings(): Collection
  {
    return $this->ratings;
  }

  public function addRating(Ratings $rating): static
  {
    if (!$this->ratings->contains($rating)) {
      $this->ratings->add($rating);
      $rating->setProduct($this);
    }

    return $this;
  }

  public function removeRating(Ratings $rating): static
  {
    if ($this->ratings->removeElement($rating)) {
      // set the owning side to null (unless already changed)
      if ($rating->getProduct() === $this) {
        $rating->setProduct(null);
      }
    }

    return $this;
  }

  public function getTotalReviews()
  {
    return $this->reviews->count();
  }

  public function rating()
  {

    // $criteria = Criteria::create()->;
    // $this->reviews->matching();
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

  public function getInformation(): array
  {
    return $this->information;
  }

  public function setInformation(array $information): static
  {
    $this->information = $information;

    return $this;
  }
}

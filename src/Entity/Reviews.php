<?php

namespace App\Entity;

// use App\Attributes\Meta;
use App\Repository\ReviewsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ReviewsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Reviews
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups('user:read')]
  private ?int $id = null;

  #[ORM\ManyToOne(targetEntity: Products::class, inversedBy: 'reviews')]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups('user:read')]
  private ?Products $product = null;

  #[ORM\ManyToOne(targetEntity: Users::class)]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups('user:read')]
  private ?Users $user = null;

  #[ORM\Column(type: 'float')]
  #[Groups('user:read')]
  private float $rating = 5.0;

  #[ORM\ManyToMany(targetEntity: Images::class)]
  #[Groups('user:read')]
  private Collection $media;

  #[ORM\Column(type: 'string', length: 100, nullable: true)]
  #[Groups('user:read')]
  private ?string $title = null;

  #[ORM\Column(type: 'text', nullable: true)]
  #[Groups('user:read')]
  private ?string $content = null;

  #[ORM\ManyToOne(targetEntity: self::class)]
  #[ORM\JoinColumn(nullable: true)]
  private ?self $parent = null;

  #[ORM\Column]
  #[Groups('user:read')]
  private ?bool $isPublished = null;

  #[ORM\OneToMany(mappedBy: 'review', targetEntity: ReviewVotes::class, orphanRemoval: true)]
  #[Groups('user:read')]
  private Collection $votes;


  public function __construct()
  {
    $this->media = new ArrayCollection();
    $this->votes = new ArrayCollection();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getProduct(): ?Products
  {
    return $this->product;
  }

  public function setProduct(?Products $product): self
  {
    $this->product = $product;

    return $this;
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

  public function getRating(): ?float
  {
    return $this->rating;
  }

  public function setRating(float $rating): self
  {
    $this->rating = $rating;

    return $this;
  }

  /**
   * @return Collection<int, Images>
   */
  public function getMedia(): Collection
  {
    return $this->media;
  }

  public function addMedium(Images $media): self
  {
    if (!$this->media->contains($media)) {
      $this->media[] = $media;
    }

    return $this;
  }

  public function removeMedia(Images $media): self
  {
    $this->media->removeElement($media);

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

  public function getContent(): ?string
  {
    return $this->content;
  }

  public function setContent(string $content): self
  {
    $this->content = $content;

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

  public function isIsPublished(): ?bool
  {
    return $this->isPublished;
  }

  public function setIsPublished(bool $isPublished): static
  {
    $this->isPublished = $isPublished;

    return $this;
  }

  public function isExpires()
  {
    return $this->createdAt > (new \DateTime())->modify('+15 days');
  }

  /**
   * @return Collection<int, ReviewVotes>
   */
  public function getVotes(): Collection
  {
    return $this->votes;
  }

  public function addVote(ReviewVotes $vote): static
  {
    if (!$this->votes->contains($vote)) {
      $this->votes->add($vote);
      $vote->setReview($this);
    }

    return $this;
  }

  public function removeVote(ReviewVotes $vote): static
  {
    if ($this->votes->removeElement($vote)) {
      // set the owning side to null (unless already changed)
      if ($vote->getReview() === $this) {
        $vote->setReview(null);
      }
    }

    return $this;
  }

  // Helper methods
  public function isExpired(): bool
  {
    return $this->createdAt < (new \DateTimeImmutable())->modify('-15 days');
  }

  public function getTotalUpvotes(): int
  {
    return $this->votes->filter(fn(ReviewVotes $vote) => $vote->isUpvote())->count();
  }

  public function getTotalDownvotes(): int
  {
    return $this->votes->filter(fn(ReviewVotes $vote) => $vote->isDownvote())->count();
  }
}

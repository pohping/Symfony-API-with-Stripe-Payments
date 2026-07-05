<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ReviewVotesRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;


#[ORM\Entity(repositoryClass: ReviewVotesRepository::class)]
class ReviewVotes
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  #[Groups('user:read')]
  private ?int $id = null;

  #[ORM\ManyToOne]
  #[ORM\JoinColumn(nullable: false)]
  #[Groups(['user:read'])]
  private ?Users $user = null;


  #[ORM\Column(length: 10)]
  #[Groups('user:read')]
  private ?string $vote = null;

  #[ORM\ManyToOne(targetEntity: Reviews::class, inversedBy: 'votes')]
  #[ORM\JoinColumn(nullable: false)]
  private ?Reviews $review = null;

  public function __construct(Users $user, string $vote)
  {
    $this->user = $user;
    $this->setVote($vote);
  }

  public function getId(): ?int
  {
    return $this->id;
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


  public function getVote(): ?string
  {
    return $this->vote;
  }

  public function setVote(string $vote): static
  {
    $this->vote = $vote;

    return $this;
  }

  public function getReview(): ?Reviews
  {
    return $this->review;
  }

  public function setReview(?Reviews $review): static
  {
    $this->review = $review;

    return $this;
  }

  public function isUpvote(): bool
  {
    return $this->vote === 'upvote';
  }

  public function isDownvote(): bool
  {
    return $this->vote === 'downvote';
  }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\StripeCustomerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StripeCustomerRepository::class)]
class StripeCustomer
{
  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;

  #[ORM\Column(length: 255)]
  private ?string $providerId = null;

  #[ORM\OneToOne(cascade: ['persist', 'remove'])]
  #[ORM\JoinColumn(nullable: false)]
  private ?Users $user = null;

  #[
    ORM\OneToMany(
      mappedBy: 'stripeCustomer',
      targetEntity: CreditCards::class
    )
  ]
  private Collection $creditCards;

  public function __construct()
  {
    $this->creditCards = new ArrayCollection();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getProviderId(): ?string
  {
    return $this->providerId;
  }

  public function setProviderId(string $providerId): static
  {
    $this->providerId = $providerId;

    return $this;
  }

  public function getUser(): ?Users
  {
    return $this->user;
  }

  public function setUser(Users $user): static
  {
    $this->user = $user;

    return $this;
  }

  /**
   * @return Collection<int, CreditCards>
   */
  public function getCreditCards(): Collection
  {
    return $this->creditCards;
  }

  public function addCreditCard(CreditCards $creditCard): static
  {
    if (!$this->creditCards->contains($creditCard)) {
      $this->creditCards->add($creditCard);
      $creditCard->setStripeCustomer($this);
    }

    return $this;
  }

  public function removeCreditCard(CreditCards $creditCard): static
  {
    if ($this->creditCards->removeElement($creditCard)) {
      // set the owning side to null (unless already changed)
      if ($creditCard->getStripeCustomer() === $this) {
        $creditCard->setStripeCustomer(null);
      }
    }

    return $this;
  }
}

<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\UsersRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UsersRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Users implements UserInterface, PasswordAuthenticatedUserInterface
{
  use TimestampableTrait;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column(type: 'integer')]
  #[Groups(['user:read'])]
  private ?int $id = null;

  #[ORM\Column(type: 'string', length: 180, unique: true)]
  #[Groups(['user:read', 'user:write'])]
  #[Assert\NotBlank(groups: ['create'])]
  #[Assert\Email()]
  private ?string $email = null;

  #[ORM\Column(type: 'json')]
  #[Groups(['user:read'])]
  private array $roles = [];

  #[ORM\Column(type: 'string', nullable: true)]
  private ?string $password = null;

  #[ORM\Column(type: 'string', length: 80, nullable: true)]
  #[Groups(['user:read'])]
  #[Assert\Length(min: 2, max: 50)]
  #[Assert\NotBlank(groups: ['create'])]
  private ?string $firstName = null;

  #[ORM\Column(type: 'string', length: 80, nullable: true)]
  #[Groups(['user:read'])]
  #[Assert\Length(min: 2, max: 50)]
  #[Assert\NotBlank(groups: ['create'])]
  private ?string $lastName = null;

  #[ORM\Column(type: 'string', length: 128, nullable: true)]
  private ?String $resetPasswordHashedToken = null;

  #[
    ORM\OneToMany(
      mappedBy: 'user',
      targetEntity: RefreshToken::class,
      orphanRemoval: true
    )
  ]
  private Collection $refreshTokens;

  #[ORM\Column(type: 'string', length: 32)]
  private string $tokenIdentifier;

  #[ORM\ManyToOne(cascade: ['persist'])]
  #[Groups('user:read')]
  private ?Images $avatar = null;

  #[ORM\OneToMany(mappedBy: 'user', targetEntity: PaymentMethods::class)]
  private Collection $paymentMethods;

  #[ORM\OneToOne(mappedBy: 'user', targetEntity: ShoppingSession::class, cascade: ['persist'])]
  private ?ShoppingSession $shoppingSession = null;

  #[ORM\OneToMany(mappedBy: 'user', targetEntity: CreditCards::class, orphanRemoval: true)]
  private Collection $creditCards;

  #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
  #[Groups('user:read')]
  private ?\DateTimeInterface $birthday = null;

  #[ORM\Column(length: 1, nullable: true)]
  #[Groups('user:read')]
  private ?string $gender = null;

  #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserPasswordResets::class, orphanRemoval: true)]
  private Collection $passwordReset;

  #[ORM\OneToMany(mappedBy: 'customer', targetEntity: Ratings::class, orphanRemoval: true)]
  private Collection $ratings;

  #[ORM\OneToMany(mappedBy: 'user', targetEntity: Addresses::class)]
  #[Groups('user:read')]
  private Collection $addresses;


  public function __construct()
  {
    $this->refreshTokens = new ArrayCollection();
    $this->paymentMethods = new ArrayCollection();
    $this->passwordReset = new ArrayCollection();
    $this->addresses = new ArrayCollection();
    $this->ratings = new ArrayCollection();

    $this->tokenIdentifier = self::generateTokenIndentifier();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getEmail(): ?string
  {
    return $this->email;
  }

  public function setEmail(string $email): self
  {
    $this->email = $email;

    return $this;
  }


  /**
   * A visual identifier that represents this user.
   *
   * @see UserInterface
   */
  public function getUserIdentifier(): string
  {
    return (string) $this->email;
  }

  /**
   * @see UserInterface
   */
  public function getRoles(): array
  {
    $roles = $this->roles;
    // guarantee every user at least has ROLE_USER
    $roles[] = 'ROLE_USER';

    return array_unique($roles);
  }

  public function setRoles(array $roles): self
  {
    $this->roles = $roles;

    return $this;
  }

  /**
   * @see PasswordAuthenticatedUserInterface
   */
  public function getPassword(): ?string
  {
    return $this->password;
  }

  public function setPassword(string $password): self
  {
    $this->password = $password;

    return $this;
  }

  /**
   * @see UserInterface
   */
  public function eraseCredentials()
  {
    // If you store any temporary, sensitive data on the user, clear it here
    // $this->plainPassword = null;
  }

  public function getFirstName(): ?string
  {
    return $this->firstName;
  }

  public function setFirstName(?string $firstName): self
  {
    $this->firstName = $firstName;

    return $this;
  }

  public function getLastName(): ?string
  {
    return $this->lastName;
  }

  public function setLastName(?string $lastName): self
  {
    $this->lastName = $lastName;
    return $this;
  }

  public function getFullName(): string
  {
    return trim("{$this->firstName} {$this->lastName}");
  }

  public function getResetPasswordHashedToken(): ?string
  {
    return $this->resetPasswordHashedToken;
  }

  public function setResetPasswordHashedToken(
    ?string $resetPasswordHashedToken
  ): self {
    $this->resetPasswordHashedToken = $resetPasswordHashedToken;

    return $this;
  }

  /**
   * @return Collection<int, RefreshToken>
   */
  public function getRefreshTokens(): Collection
  {
    return $this->refreshTokens;
  }

  public function addRefreshToken(RefreshToken $refreshToken): self
  {
    if (!$this->refreshTokens->contains($refreshToken)) {
      $this->refreshTokens[] = $refreshToken;
      $refreshToken->setUser($this);
    }

    return $this;
  }

  public function removeRefreshToken(RefreshToken $refreshToken): self
  {
    if ($this->refreshTokens->removeElement($refreshToken)) {
      // set the owning side to null (unless already changed)
      if ($refreshToken->getUser() === $this) {
        $refreshToken->setUser(null);
      }
    }

    return $this;
  }

  public function getTokenIdentifier(): ?string
  {
    return $this->tokenIdentifier;
  }

  public function setTokenIdentifier(string $tokenIdentifier): self
  {
    $this->tokenIdentifier = $tokenIdentifier;

    return $this;
  }

  public function renewTokenIdentifier(): self
  {
    $this->tokenIdentifier = self::generateTokenIndentifier();

    return $this;
  }

  private static function generateTokenIndentifier(): string
  {
    return bin2hex(random_bytes(8));
  }


  public function getAvatar(): ?Images
  {
    return $this->avatar;
  }

  public function setAvatar(?Images $avatar): self
  {
    $this->avatar = $avatar;

    return $this;
  }

  /**
   * @return Collection<int, PaymentMethods>
   */
  public function getPaymentMethods(): Collection
  {
    return $this->paymentMethods;
  }

  public function getShoppingSession(): ?ShoppingSession
  {
    return $this->shoppingSession;
  }

  public function setShoppingSession(?ShoppingSession $shoppingSession): static
  {
    // unset the owning side of the relation if necessary
    if ($shoppingSession === null && $this->shoppingSession !== null) {
      $this->shoppingSession->setUser(null);
    }

    // set the owning side of the relation if necessary
    if ($shoppingSession !== null && $shoppingSession->getUser() !== $this) {
      $shoppingSession->setUser($this);
    }

    $this->shoppingSession = $shoppingSession;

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
      $creditCard->setUser($this);
    }

    return $this;
  }

  public function removeCreditCard(CreditCards $creditCard): static
  {
    if ($this->creditCards->removeElement($creditCard)) {
      // set the owning side to null (unless already changed)
      if ($creditCard->getUser() === $this) {
        $creditCard->setUser(null);
      }
    }

    return $this;
  }


  public function getBirthday(): ?\DateTimeInterface
  {
    return $this->birthday;
  }

  public function setBirthday(?\DateTimeInterface $birthday): static
  {
    $this->birthday = $birthday;

    return $this;
  }

  public function getGender(): ?string
  {
    return $this->gender;
  }

  public function setGender(?string $gender): static
  {
    $this->gender = $gender;

    return $this;
  }

  /**
   * @return Collection<int, UserPasswordResets>
   */
  public function getPasswordReset(): Collection
  {
    return $this->passwordReset;
  }

  public function addPasswordReset(UserPasswordResets $passwordReset): static
  {
    if (!$this->passwordReset->contains($passwordReset)) {
      $this->passwordReset->add($passwordReset);
      $passwordReset->setUser($this);
    }

    return $this;
  }

  public function removePasswordReset(UserPasswordResets $passwordReset): static
  {
    if ($this->passwordReset->removeElement($passwordReset)) {
      // set the owning side to null (unless already changed)
      if ($passwordReset->getUser() === $this) {
        $passwordReset->setUser(null);
      }
    }

    return $this;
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
      $rating->setCustomer($this);
    }

    return $this;
  }

  public function removeRating(Ratings $rating): static
  {
    if ($this->ratings->removeElement($rating)) {
      // set the owning side to null (unless already changed)
      if ($rating->getCustomer() === $this) {
        $rating->setCustomer(null);
      }
    }

    return $this;
  }

  /**
   * @return Collection<int, Addresses>
   */
  public function getAddresses(): Collection
  {
    return $this->addresses;
  }

  public function addAddress(Addresses $address): static
  {
    if (!$this->addresses->contains($address)) {
      $this->addresses->add($address);
      $address->setUser($this);
    }

    return $this;
  }

  public function removeAddress(Addresses $address): static
  {
    if ($this->addresses->removeElement($address)) {
      // set the owning side to null (unless already changed)
      if ($address->getUser() === $this) {
        $address->setUser(null);
      }
    }

    return $this;
  }
}

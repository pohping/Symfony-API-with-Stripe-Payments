<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Users;
use App\Entity\RefreshToken;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @extends ServiceEntityRepository<RefreshToken>
 *
 * @method RefreshToken|null find($id, $lockMode = null, $lockVersion = null)
 * @method RefreshToken|null findOneBy(array $criteria, array $orderBy = null)
 * @method RefreshToken[]    findAll()
 * @method RefreshToken[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class RefreshTokenRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, RefreshToken::class);
  }

  public function add(RefreshToken $entity, bool $flush = false): void
  {
    $this->getEntityManager()->persist($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function remove(RefreshToken $entity, bool $flush = false): void
  {
    $this->getEntityManager()->remove($entity);

    if ($flush) {
      $this->getEntityManager()->flush();
    }
  }

  public function removeCollectionByUser(Users $user)
  {
    return $this->createQueryBuilder('r')
      ->delete()
      ->where('r.user = :user')
      ->setParameter('user', $user)
      ->getQuery()
      ->execute();
  }

  /**
   * Find a valid (non-expired) refresh token by its hashed value
   */
  public function findValidToken(string $hashedToken): ?RefreshToken
  {
    return $this->createQueryBuilder('rt')
      ->andWhere('rt.hashedToken = :hashedToken')
      ->andWhere('rt.expiryAt > :now')
      ->setParameter('hashedToken', $hashedToken)
      ->setParameter('now', new \DateTimeImmutable())
      ->getQuery()
      ->getOneOrNullResult();
  }

  /**
   * Find all valid refresh tokens for a user
   * 
   * @return RefreshToken[]
   */
  public function findValidTokensByUser(Users $user): array
  {
    return $this->createQueryBuilder('rt')
      ->andWhere('rt.user = :user')
      ->andWhere('rt.expiryAt > :now')
      ->setParameter('user', $user)
      ->setParameter('now', new \DateTimeImmutable())
      ->orderBy('rt.expiryAt', 'ASC')
      ->getQuery()
      ->getResult();
  }

  /**
   * Delete all expired refresh tokens (cleanup)
   */
  public function deleteExpiredTokens(): int
  {
    return $this->createQueryBuilder('rt')
      ->delete()
      ->where('rt.expiryAt <= :now')
      ->setParameter('now', new \DateTimeImmutable())
      ->getQuery()
      ->execute();
  }

  /**
   * Delete all refresh tokens for a specific user (logout from all devices)
   */
  public function deleteAllForUser(Users $user): int
  {
    return $this->createQueryBuilder('rt')
      ->delete()
      ->where('rt.user = :user')
      ->setParameter('user', $user)
      ->getQuery()
      ->execute();
  }

  /**
   * Check if user has any valid refresh token
   */
  public function hasValidToken(Users $user): bool
  {
    return (bool) $this->createQueryBuilder('rt')
      ->select('COUNT(rt.id)')
      ->andWhere('rt.user = :user')
      ->andWhere('rt.expiryAt > :now')
      ->setParameter('user', $user)
      ->setParameter('now', new \DateTimeImmutable())
      ->getQuery()
      ->getSingleScalarResult();
  }
}

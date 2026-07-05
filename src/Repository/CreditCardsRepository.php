<?php

namespace App\Repository;

use App\Entity\CreditCards;
use App\Entity\Users;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\Parameter;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CreditCards>
 *
 * @method CreditCards|null find($id, $lockMode = null, $lockVersion = null)
 * @method CreditCards|null findOneBy(array $criteria, array $orderBy = null)
 * @method CreditCards[]    findAll()
 * @method CreditCards[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class CreditCardsRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, CreditCards::class);
  }


  public function findByUser(Users|null $user): array
  {
    $query = $this->createQueryBuilder('c')
      ->innerJoin(
        'c.stripeCustomer',
        'sc',
        'with',
        'c.stripeCustomer = sc'
      )
      ->andWhere('sc.user = :user')
      ->setParameter('user', $user)
      ->addCriteria($this->getApiCriteria())
      ->getQuery();

    // dd($query);

    return $query->getResult();
  }

  public function uncheckedOtherDefaultCard(CreditCards $creditCard)
  {
    $qb = $this->createQueryBuilder('c');
    $query = $qb->update()
      ->set('c.isDefault', ':isDefault')
      ->where('c <> :creditCard')
      ->andWhere('c.user = :user')
      ->setParameters(new ArrayCollection([
        new Parameter('isDefault', false, Types::BOOLEAN),
        new Parameter('creditCard', $creditCard),
        new Parameter('user', $creditCard->getUser())
      ]))
      ->getQuery();

    return $query->execute();
  }
}

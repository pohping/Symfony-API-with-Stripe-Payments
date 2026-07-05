<?php

namespace App\Repository;

use App\Entity\ReviewVotes;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ReviewVotes>
 *
 * @method ReviewVotes|null find($id, $lockMode = null, $lockVersion = null)
 * @method ReviewVotes|null findOneBy(array $criteria, array $orderBy = null)
 * @method ReviewVotes[]    findAll()
 * @method ReviewVotes[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ReviewVotesRepository extends ServiceEntityRepository
{
  public function __construct(ManagerRegistry $registry)
  {
    parent::__construct($registry, ReviewVotes::class);
  }
}

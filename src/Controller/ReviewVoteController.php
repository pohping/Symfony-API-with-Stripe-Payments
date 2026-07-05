<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\ReviewVotes;
use App\Repository\ReviewsRepository;
use App\Repository\ReviewVotesRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class ReviewVoteController extends BaseController
{
  #[Route('/reviews/{id}/votes', methods: 'POST')]
  public function vote(string $id, ReviewsRepository $reviewsRepository, ReviewVotesRepository $reviewVotesRepository): Response
  {
    $review = $reviewsRepository->find($id);

    if (!$review) {
      throw new NotFoundHttpException('Review not found.');
    }

    $vote = $this->handleRequest(ReviewVotes::class);

    $user = $this->getUser();
    if (!$user) {
      throw new BadRequestHttpException('You must be logged in to vote.');
    }

    // Check if user already voted on this review
    $existingVote = $reviewVotesRepository->findOneBy([
      'user' => $user,
      'review' => $review
    ]);

    if ($existingVote) {
      // Update existing vote
      $existingVote->setVote($vote->getVote());
      $this->em->flush();
      return $this->jsonapi($existingVote);
    }

    // Create new vote
    $vote
      ->setUser($user)
      ->setReview($review);


    $this->em->persist($vote);
    $this->em->flush();

    return $this->response($vote, Response::HTTP_CREATED);
  }
}

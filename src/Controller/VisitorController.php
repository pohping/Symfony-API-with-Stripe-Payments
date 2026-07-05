<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Visitor;
use App\Repository\VisitorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class VisitorController extends BaseController
{
  private const VISITOR_COOKIE_NAME = 'VISITOR_ID';
  private const COOKIE_LIFETIME = '+1 year';

  #[Route('/visitors/track', name: 'api_visitor_track', methods: ['POST'])]
  public function trackVisitor(Request $request, EntityManagerInterface $em, VisitorRepository $visitorRepository)
  {
    $cookieVisitorId = $request->cookies->get(self::VISITOR_COOKIE_NAME);
    $ip = $request->getClientIp();

    $visitor = null;
    $isNew = false;

    // Try to find existing visitor
    if ($cookieVisitorId && $visitor = $visitorRepository->find($cookieVisitorId)) {
      return $this->response($visitor, 200, ['groups' => ['admin:read']]);
    }

    // Create new visitor
    $visitor = new Visitor();
    $visitor->setIp($ip);

    $this->em->persist($visitor);
    $this->em->flush();

    $isNew = true;

    $response = $this->response($visitor, 200, ['groups' => ['admin:read']]);

    // Set cookie for new visitors
    if ($isNew) {
      $cookie = Cookie::create(self::VISITOR_COOKIE_NAME)
        ->withValue((string)$visitor->getId())
        ->withExpires(self::COOKIE_LIFETIME)
        ->withSecure(true)
        ->withHttpOnly(false)
        ->withSameSite(Cookie::SAMESITE_LAX);

      $response->headers->setCookie($cookie);
    }

    return $response;
  }

  #[Route('/api/visitors/count', name: 'api_visitor_count', methods: ['GET'])]
  public function getTotalVisitors(VisitorRepository $visitorRepository)
  {
    $total = $visitorRepository->countTotalVisitors();

    return $this->response(null, 200, ['meta' => ['totalVisitors' => $total]]);
  }
}

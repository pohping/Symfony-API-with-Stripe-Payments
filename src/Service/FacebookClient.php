<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Users;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class FacebookClient
{
  public function __construct(
    private HttpClientInterface $client,
    private RouterInterface $router,
    private EntityManagerInterface $entityManager,
    private string $publicKey,
    private string $secretKey
  ) {}

  private function getAccessToken(string $code)
  {
    try {
      $response = $this->client->request(
        'GET',
        'https://graph.facebook.com/v14.0/oauth/access_token',
        [
          'query' => [
            'client_id' => $this->publicKey,
            'redirect_uri' => $this->router->generate('app_security_facebook_callback', [], RouterInterface::ABSOLUTE_URL),
            'client_secret' => $this->secretKey,
            'code' => $code
          ]
        ]
      );
      return $response->toArray()['access_token'] ?? '';
    } catch (\Throwable $e) {
      throw new BadRequestHttpException('Invalid code. This authorization code has been used.');
    }
  }

  private function getProfile(string $token)
  {
    try {
      $response = $this->client->request(
        'GET',
        'https://graph.facebook.com/v14.0/me',
        [
          'query' => [
            'fields' => 'first_name,last_name,email,picture{url}',
            'access_token' => $token
          ]
        ]
      );
      return $response->toArray();
    } catch (\Throwable $e) {
      throw new BadRequestHttpException('Invalid request. Unsupported get request.');
    }
  }

  public function getUser(string| null $code)
  {
    if (!$code) {
      throw new BadRequestHttpException('Code not found.');
    }

    $token = $this->getAccessToken($code);
    $profile = $this->getProfile($token);

    $currentUser = $this->entityManager->getRepository(Users::class)->findOneBy(['email' => $profile['email'] ?? '']);
    if ($currentUser) {
      return $currentUser;
    }

    // Create new user if not exist
    $user = new Users();
    $user->setFirstName($profile['first_name'])
      ->setLastName($profile['last_name'])
      ->setEmail($profile['email']);

    $this->entityManager->persist($user);
    $this->entityManager->flush();

    return $user;
  }
}

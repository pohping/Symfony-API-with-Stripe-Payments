<?php

namespace App\Service;

use App\Entity\Users;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class GoogleClient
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
        'POST',
        'https://oauth2.googleapis.com/token',
        [
          'query' => [
            'code' => $code,
            'client_id' => $this->publicKey,
            'client_secret' => $this->secretKey,
            'redirect_uri' => $this->router->generate('app_security_google_callback', [], RouterInterface::ABSOLUTE_URL),
            'grant_type' => 'authorization_code'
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
        'https://www.googleapis.com/userinfo/v2/me',
        [
          'headers' => [
            "Authorization: Bearer $token"
          ]
        ]
      );
      return $response->toArray();
    } catch (\Throwable $e) {
      throw new BadRequestHttpException('Invalid request. Unsupported get request.');
    }
  }

  public function getUser(string|null $code)
  {
    $token = $this->getAccessToken($code);
    $profile = $this->getProfile($token);

    $currentUser = $this->entityManager->getRepository(Users::class)->findOneBy(['email' => $profile['email'] ?? '']);
    if ($currentUser) {
      return $currentUser;
    }

    // Create new user if not exist
    $user = new Users();
    $user->setFirstName($profile['given_name'])
      ->setLastName($profile['family_name'])
      ->setEmail($profile['email']);

    $this->entityManager->persist($user);
    $this->entityManager->flush();

    return $user;
  }
}

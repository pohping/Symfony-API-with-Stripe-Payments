<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Users;
use App\Repository\RefreshTokenRepository;
use App\Repository\UsersRepository;
use App\Security\LoginAuthenticator;
use App\Service\AuthenticationService;
use App\Service\TokenService;
use Google\Client;
use Google\Service\Oauth2;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\UserAuthenticatorInterface;

#[Route('/api/security')]
class SecurityController extends BaseController
{
  #[Route('/register', methods: ['POST'])]
  public function register(
    LoginAuthenticator $loginAuthenticator,
    UserAuthenticatorInterface $userAuthenticator,
    Request $request,
    UserPasswordHasherInterface $passwordHasher,
    UsersRepository $usersRepository,
  ) {
    $user = $this->handleRequest(Users::class);

    $existingUser = $usersRepository->findOneBy([
      'email' => $user->getEmail(),
    ]);

    if ($existingUser) {
      throw new ConflictHttpException('Email is already registered.');
    }

    $this->validate($user);

    $plainTextPassword = $user->getPassword();
    $hashedPassword = $passwordHasher->hashPassword(
      $user,
      $plainTextPassword
    );
    $user->setPassword($hashedPassword);

    $this->em->persist($user);
    $this->em->flush();

    return $userAuthenticator->authenticateUser(
      $user,
      $loginAuthenticator,
      $request
    );
  }

  #[Route('/login', methods: ['POST'])]
  public function login() {}

  #[Route('/logout', methods: ['POST'])]
  public function logout(AuthenticationService $authenticationService)
  {
    $response = new Response(null, 204);
    return $authenticationService->clearCookies($response);
  }

  #[Route('/refresh-token', methods: ['POST'])]
  public function renewAccessToken(
    AuthenticationService $authenticationService,
    TokenService $tokenService,
    Request $request,
    RefreshTokenRepository $refreshTokenRepository
  ) {

    $token = $request->cookies->get(AuthenticationService::REFRESH_TOKEN_NAME);

    if (!$token) {
      throw new BadRequestHttpException('Refresh token not found.');
    }

    $refreshToken = $refreshTokenRepository->findValidToken($tokenService->setToken($token)->getHashedToken());

    if (!$refreshToken) {
      throw new UnauthorizedHttpException('Invalid or expired refresh token.');
    }

    return $authenticationService->success($refreshToken->getUser());
  }

  #[Route('/google-oauth', methods: ['POST'])]
  public function googleOauth(
    Request $request,
    AuthenticationService $authenticationService,
    UsersRepository $usersRepository,
  ): Response {
    $data = $request->toArray();

    if (!isset($data['clientId'], $data['accessToken'])) {
      throw new BadRequestHttpException('Client ID and access token are required.');
    }

    $client = new Client();
    $client->setClientId($data['clientId']);
    $client->setAccessToken($data['accessToken']);

    $oauth = new Oauth2($client);
    $userInfo = $oauth->userinfo->get();

    if (!$userInfo || !$userInfo['verified_email']) {
      throw new AccessDeniedHttpException('Google authentication failed or email not verified.');
    }

    $user = $usersRepository->findOneBy(['email' => $userInfo['email']]);

    if ($user) {
      return $authenticationService->success($user);
    }

    // Create new user from Google data
    $user = new Users();
    $user
      ->setEmail($userInfo['email'])
      ->setFirstName($userInfo['given_name'] ?? '')
      ->setLastName($userInfo['family_name'] ?? '');

    $this->em->persist($user);
    $this->em->flush();

    return $this->json($user, Response::HTTP_CREATED);
  }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\EmailChangeRequest;
use App\Entity\UserPasswordResets;
use App\Entity\Users;
use App\Repository\EmailChangeRequestRepository;
use App\Repository\UserPasswordResetsRepository;
use App\Repository\UsersRepository;
use App\Service\OtpService;
use App\Service\TokenService;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/account')]
class AccountController extends BaseController
{
  #[Route('/email/request-code', methods: 'POST')]
  public function requestEmailCode(
    Request $request,
    UserPasswordHasherInterface $passwordHasher,
    EmailChangeRequestRepository $emailChangeRequestRepository,
    MailerInterface $mailer,
    OtpService $otpService
  ) {
    $data = $request->toArray();
    $currentPassword = $data['password'] ?? null;
    $newEmail = $data['new_email'] ?? null;

    if (!$currentPassword || !$newEmail) {
      throw new BadRequestHttpException('Current password and new email are required.');
    }

    /** @var Users $user */
    $user = $this->getUser();

    if ($newEmail === $user->getEmail()) {
      throw new ConflictHttpException('This email is already in use.');
    }

    if (!$passwordHasher->isPasswordValid($user, $currentPassword)) {
      throw new AccessDeniedHttpException('Invalid current password.');
    }

    $otp = $otpService->generate($user->getEmail());

    $emailChangeRequest = $emailChangeRequestRepository->findOneBy(['user' => $user]);

    if ($emailChangeRequest) {
      $emailChangeRequest
        ->setNewEmail($newEmail)
        ->setOneTimePassword($otp);
    } else {
      $emailChangeRequest = new EmailChangeRequest();
      $emailChangeRequest
        ->setUser($user)
        ->setNewEmail($newEmail)
        ->setOneTimePassword($otp);
      $this->em->persist($emailChangeRequest);
    }

    $this->em->flush();

    // Send email
    $email = (new TemplatedEmail())
      ->from(new Address('noreply@localhost.com'))
      ->to($newEmail)
      ->subject('Confirm your email change')
      ->htmlTemplate('emails/email_change.html.twig')
      ->context([
        'otp' => $otp,
        'user' => $user,
      ]);

    $mailer->send($email);

    return $this->json(['status' => 'success', 'message' => 'Verification code sent.'], 200);
  }

  #[Route('/email/change-email', methods: ['PATCH'])]
  public function changeEmail(Request $request, EmailChangeRequestRepository $emailChangeRequestRepository)
  {
    $data = $request->toArray();
    $otp = $data['otp'] ?? null;

    if (!$otp) {
      throw new BadRequestHttpException('OTP is required.');
    }

    /** @var Users */
    $user = $this->getUser();

    $emailChangeRequest = $emailChangeRequestRepository->findOneBy(['user' => $user]);


    if (!$emailChangeRequest) {
      throw new NotFoundHttpException('No email change request found.');
    }

    if ($emailChangeRequest->getOneTimePassword() !== $otp) {
      throw new UnprocessableEntityHttpException('Invalid OPT.');
    }

    if ($emailChangeRequest->isExpired()) {
      throw new UnprocessableEntityHttpException('OTP has expired. Please request a new one.');
    }

    $user->setEmail($emailChangeRequest->getNewEmail());
    $this->em->flush();

    return $this->json($user);
  }

  /**
   * Lookup for existing customer with given email
   */
  #[Route('/email-lookup/{email}', methods: ['HEAD'])]
  public function emailLookup(string $email, UsersRepository $usersRepository): Response
  {
    if ($usersRepository->findOneBy(['email' => $email])) {
      return new Response(null, 204);
    }

    throw new NotFoundHttpException();
  }

  #[Route('/password/request-code', methods: ['POST'])]
  public function requestPasswordCode(
    Request $request,
    OtpService $otpService,
    UsersRepository $usersRepository,
    MailerInterface $mailer,
    UserPasswordResetsRepository $userPasswordResetsRepository
  ): Response {
    $email = $request->toArray()['email'] ?? null;

    if (!$email) {
      throw new BadRequestHttpException('Email is required.');
    }

    $user = $usersRepository->findOneBy(['email' => $email]);

    if (!$user) {
      throw new NotFoundHttpException("No user found for email {$email}");
    }

    if (!$user) {
      throw new NotFoundHttpException('No account found with this email.');
    }

    $otp = $otpService->generate($email);

    $passwordReset = $userPasswordResetsRepository->findOneBy(['user' => $user])
      ?? new UserPasswordResets();

    $passwordReset
      ->setOtp($otp)
      ->setUser($user)
      ->setRequestedAt(new \DateTimeImmutable());

    if (!$passwordReset->getId()) {
      $this->em->persist($passwordReset);
    }

    $emailMessage = (new Email())
      ->from('noreply@localhost.com')
      ->to($user->getEmail())
      ->subject('Password Reset Code')
      ->text("Your verification code is: {$otp}\nThis code expires in 5 minutes.");

    $mailer->send($emailMessage);

    return $this->json(['status' => 'success'], Response::HTTP_CREATED);
  }


  #[Route('/password/verify-code', methods: ['PATCH'])]
  public function verifyPasswordCode(Request $request, UserPasswordResetsRepository $userPasswordResetsRepository, UsersRepository $usersRepository, TokenService $tokenService): Response
  {
    $data = $request->toArray();
    $account = $data['account'] ?? null;
    $code = $data['code'] ?? null;

    if (!$code || !$account) {
      throw new BadRequestHttpException('Account and code are required.');
    }

    $user = $usersRepository->findOneBy(['email' => $account]);

    if (!$user) {
      throw new NotFoundHttpException('User not found');
    }

    $passwordReset = $userPasswordResetsRepository->findOneBy(['user' => $user]);

    if (!$passwordReset) {
      throw new NotFoundHttpException('No password reset request found.');
    }

    if ($passwordReset->isExpired()) {
      throw new UnprocessableEntityHttpException('Verification code has expired.');
    }

    if ($passwordReset->getOtp() !== $code) {
      throw new UnprocessableEntityHttpException('Invalid verification code.');
    }

    // Generate secure token and store it
    $hashedToken = $tokenService->getHashedToken();
    $passwordReset->setToken($hashedToken);

    $this->em->flush();

    // Set cookie for next step (reset password)
    $response = $this->jsonapi($user);
    $response->headers->setCookie(
      Cookie::create('password-reset', $hashedToken, 0, '/')
    );

    return $response;
  }

  #[Route('/password/reset', methods: ['PATCH'])]
  public function resetPassword(Request $request, UserPasswordResetsRepository $userPasswordResetsRepository, UserPasswordHasherInterface $encoder): Response
  {
    $token = $request->cookies->get('password-reset');

    if (!$token) {
      throw new BadRequestHttpException('Password reset token is missing.');
    }

    $passwordReset = $userPasswordResetsRepository->findOneBy(['token' => $token]);

    if (!$passwordReset) {
      throw new UnprocessableEntityHttpException('Invalid or expired reset token.');
    }

    $newPassword = $request->toArray()['password'] ?? null;

    if (!$newPassword) {
      throw new BadRequestHttpException('New password is required.');
    }

    $user = $passwordReset->getUser();

    $user->setPassword(
      $encoder->hashPassword($user, $newPassword)
    );

    // Clean up
    $this->em->remove($passwordReset);
    $this->em->flush();

    return $this->json(['status' => 'success']);
  }
}

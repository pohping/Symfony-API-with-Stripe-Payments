<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Addresses;
use App\Entity\Users;
use App\Repository\AddressesRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class AddressController extends BaseController
{
  #[Route('/users/me/addresses', methods: ['GET'])]
  public function listCurrentUserAddresses(AddressesRepository $addressesRepository): Response
  {
    $user = $this->getUser();
    if (!$user) {
      throw new AccessDeniedHttpException('You must be logged in to view addresses.');
    }

    $addresses = $addressesRepository->findBy(['user' => $user]);

    return $this->jsonapi($addresses);
  }

  #[Route('/addresses/{id}', methods: ['GET'])]
  public function show(string $id, AddressesRepository $addressesRepository): Response
  {
    $address = $addressesRepository->find($id);

    if (!$address) {
      throw new NotFoundHttpException('Address not found.');
    }

    return $this->jsonapi($address);
  }

  #[Route('/addresses', methods: ['POST'])]
  public function create(): Response
  {
    /** @var Addresses $address */
    $address = $this->handleRequest(Addresses::class);

    /** @var Users $user */
    $user = $this->getUser();
    if (!$user) {
      throw new AccessDeniedHttpException('You must be logged in to create an address.');
    }

    $address->setUser($user);

    // If this is the first address, make it default
    if ($user->getAddresses()->isEmpty()) {
      $address->setIsDefault(true);
    }

    $this->em->persist($address);
    $this->em->flush();

    return $this->jsonapi($address, Response::HTTP_CREATED);
  }

  #[Route('/addresses/{id}', methods: ['PATCH'])]
  public function edit(string $id, AddressesRepository $addressesRepository): Response
  {
    /** @var Addresses $address */
    $address = $this->handleRequest(Addresses::class);

    $existingAddress = $addressesRepository->find($id);

    if (!$existingAddress) {
      throw new NotFoundHttpException('Address not found.');
    }

    /** @var Users $user */
    $user = $this->getUser();
    if ($existingAddress->getUser() !== $user) {
      throw new AccessDeniedHttpException('You do not have permission to edit this address.');
    }

    // Check if ID in body matches route ID
    if ((string)$address->getId() !== $id) {
      throw new BadRequestHttpException('ID mismatch between URL and payload.');
    }

    // Handle default address logic
    if ($address->isDefault()) {
      $addressesRepository->uncheckOtherDefaultAddresses($user, $existingAddress);
    }

    $this->em->flush();

    return $this->jsonapi($existingAddress);
  }

  #[Route('/addresses/{id}', methods: ['DELETE'])]
  public function delete(string $id, AddressesRepository $addressesRepository): Response
  {
    $address = $addressesRepository->find($id);

    if (!$address) {
      throw new NotFoundHttpException('Address not found.');
    }

    $user = $this->getUser();
    if ($address->getUser() !== $user) {
      throw new AccessDeniedHttpException('You do not have permission to delete this address.');
    }

    $this->em->remove($address);
    $this->em->flush();

    return $this->response(null, 204);
  }
}

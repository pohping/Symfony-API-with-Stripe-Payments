<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\ValidationException;
use App\Service\JsonApiResponseService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

abstract class BaseController extends AbstractController
{
  protected readonly SerializerInterface $serializer;
  protected readonly NormalizerInterface $normalizer;
  protected readonly EntityManagerInterface $em;
  protected readonly JsonApiResponseService $jsonApiResponseService;
  protected readonly ValidatorInterface $validator;
  protected readonly Security $security;

  private readonly \Symfony\Component\HttpFoundation\Request $request;

  public function __construct(
    RequestStack $requestStack,
    SerializerInterface $serializer,
    NormalizerInterface $normalizer,
    EntityManagerInterface $entityManager,
    JsonApiResponseService $jsonApiResponseService,
    ValidatorInterface $validator,
    Security $security
  ) {
    $this->request = $requestStack->getCurrentRequest();
    $this->serializer = $serializer;
    $this->normalizer = $normalizer;
    $this->em = $entityManager;
    $this->jsonApiResponseService = $jsonApiResponseService;
    $this->validator = $validator;
    $this->security = $security;
  }

  protected function validate(object $entity, array $groups = []): void
  {
    $errors = $this->validator->validate($entity, null, $groups);

    if (count($errors) > 0) {
      throw new ValidationException($errors);
    }
  }

  protected function find(string $className, mixed $id): object
  {
    $entity = $this->em->find($className, $id);

    if (!$entity) {
      $shortName = (new \ReflectionClass($className))->getShortName();
      throw new NotFoundHttpException(sprintf('%s with id "%s" not found.', $shortName, $id));
    }

    return $entity;
  }

  protected function save(object $entity, ?callable $callback = null): void
  {
    $this->validate($entity, ['create']);

    if ($callback) {
      $callback($entity);
    }

    $this->em->persist($entity);
    $this->em->flush();
  }

  protected function update(object $entity): void
  {
    $this->validate($entity);
    $this->em->flush();
  }

  protected function flush(): void
  {
    $this->em->flush();
  }

  /* ----------------------------- Response Helper ---------------------------- */
  protected function ok(mixed $data = null): Response
  {
    return $this->jsonApiResponseService->getResponse($data, Response::HTTP_OK);
  }

  protected function created(mixed $data = null): Response
  {
    return $this->jsonApiResponseService->getResponse($data, Response::HTTP_CREATED);
  }

  protected function response(mixed $data = null, int $status = 200, array $context = []): Response
  {
    $context['is_resource_object'] = true;
    return $this->jsonApiResponseService->getResponse($data, $status, $context);
  }

  protected function jsonapi(
    mixed $data = null,
    int $status = 200,
    array $context = []
  ): Response {
    $defaultContext = $this->getDefaultJsonApiContext();
    $context = array_merge($defaultContext, $context);

    return $this->jsonApiResponseService->getResponse($data, $status, $context);
  }

  private function getDefaultJsonApiContext(): array
  {
    $context = [
      'is_resource_object' => true,
      'groups' => ['user:read'],
      'circular_reference_handler' => fn($object) => ['id' => $object->getId() ?? null],
    ];

    // Add role-based groups
    if ($user = $this->security->getUser()) {
      foreach ($user->getRoles() as $role) {
        $roleName = strtolower(substr($role, 5)); // Remove ROLE_ prefix
        if ($roleName !== 'user') {
          $context['groups'][] = sprintf('%s:read', $roleName);
        }
      }
    }

    return $context;
  }

  /**
   * @template T
   * @param class-string<T> $class
   * @return T
   */
  protected function handleRequest(string $class, array $context = []): object
  {
    $content = $this->request->getContent();

    if (empty($content) || !$this->isJson($content)) {
      throw new BadRequestHttpException('Invalid or empty JSON payload.');
    }

    return $this->serializer->deserialize(
      $content,
      $class,
      $this->request->getContentTypeFormat() ?? 'json',
      $context
    );
  }

  protected static function isJson(string $string): bool
  {
    json_decode($string);
    return json_last_error() === JSON_ERROR_NONE;
  }
}

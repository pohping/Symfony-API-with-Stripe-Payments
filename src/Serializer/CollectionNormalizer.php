<?php

declare(strict_types=1);

namespace App\Serializer;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Exception\UnexpectedValueException;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Normalizes/denormalizes iterable collections (arrays, ArrayCollection,
 * Doctrine Paginator, ...) to/from the JSON:API "data" document shape.
 *
 * Delegates the normalization of each individual element to ItemNormalizer
 * (via the aware $normalizer/$denormalizer) and is responsible only for the
 * collection-level envelope: the "data" array, "included" merging, and
 * pagination "links"/"meta".
 */
final class CollectionNormalizer implements
  NormalizerInterface,
  \Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface,
  \Symfony\Component\Serializer\Normalizer\DenormalizerInterface,
  \Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface
{
  use NormalizerAwareTrait;
  use DenormalizerAwareTrait;

  public const FORMAT = 'jsonapi';

  public function __construct(
    private RequestStack $requestStack,
    private UrlGeneratorInterface $urlGenerator
  ) {}

  public function supportsDenormalization(
    mixed $data,
    string $type,
    ?string $format = null,
    array $context = []
  ): bool {
    return $format === self::FORMAT &&
      $this->isCollectionType($type) &&
      is_iterable($data) &&
      isset($data['data']);
  }

  private function isCollectionType(string $type): bool
  {
    return str_ends_with($type, '[]');
  }

  public function denormalize(
    mixed $data,
    string $type,
    ?string $format = null,
    array $context = []
  ): mixed {
    $collection = new ArrayCollection();

    // Strip the trailing "[]" collection marker to get the element class,
    // e.g. "App\Entity\Book[]" => "App\Entity\Book".
    $className = preg_replace('/\[|\]/', '', $type);

    foreach ($data['data'] as $dataElement) {
      $object = $this->denormalizer->denormalize(
        ['data' => $dataElement],
        $className,
        $format,
        $context
      );

      $collection->add($object);
    }

    return $collection;
  }

  public function supportsNormalization(
    mixed $data,
    ?string $format = null,
    array $context = []
  ): bool {
    if ($data instanceof ConstraintViolationListInterface) {
      return false;
    }

    return self::FORMAT === $format && is_iterable($data);
  }

  /**
   * {@inheritDoc}
   *
   * supportsNormalization()/supportsDenormalization() inspect the actual
   * data (e.g. checking for a "data" key, delegating to isCollectionType())
   * rather than relying purely on $type, so support isn't safely
   * cacheable by type.
   */
  public function getSupportedTypes(?string $format): array
  {
    return [
      '*' => false,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function normalize(
    mixed $object,
    ?string $format = null,
    array $context = []
  ): array|string|int|float|bool|\ArrayObject|null {
    // When normalizing as a nested/sub-level value (e.g. a to-many
    // relationship on a resource) we want the raw list of normalized
    // elements, not a full JSON:API document with pagination.
    if (isset($context['api_sub_level'])) {
      return $this->normalizeRawCollection($object, $format, $context);
    }

    $paginationData = $this->getPaginationData($object, $context);
    $itemsData = $this->getItemsData($object, $format, $context);

    return array_merge_recursive([], $paginationData, $itemsData);
  }

  /**
   * Builds the "links" and "meta" pagination blocks for a top-level
   * collection document. Returns an empty array for non-paginated
   * collections.
   */
  private function getPaginationData(object $object, array $context = []): array
  {
    if (!$object instanceof Paginator) {
      return [];
    }

    [
      $currentPage,
      $itemsPerPage,
      $lastPage,
      $totalItem,
      $totalPage
    ] = $this->getPaginationConfig($object);

    $meta = [
      'itemsPerPage' => (int) $itemsPerPage,
      'currentPage' => (int) $currentPage,
      'totalItem' => (int) $totalItem,
      'totalPage' => (int) $totalPage,
    ];

    $links = [
      'self' => $this->createPaginationLink(),
      'first' => $this->createPaginationLink(1),
      'last' => null,
      'prev' => null,
      'next' => null,
    ];

    if ($lastPage) {
      $links['last'] = $this->createPaginationLink($lastPage);
    }

    if (1 !== $currentPage) {
      $links['prev'] = $this->createPaginationLink($currentPage - 1);
    }

    if ($lastPage && $currentPage < $lastPage) {
      $links['next'] = $this->createPaginationLink($currentPage + 1);
    }

    return [
      'links' => $links,
      'meta' => $meta,
    ];
  }

  /**
   * Resolves the current page/page size/total counters for a paginated
   * collection, based on the incoming request's "_api_pagination"
   * attribute and the Doctrine Paginator's item count.
   *
   * @return array{0: int, 1: int, 2: int, 3: int, 4: int} [currentPage, itemsPerPage, lastPage, totalItems, totalPage]
   */
  private function getPaginationConfig(iterable $object): array
  {
    $paginationParam = $this->requestStack
      ->getCurrentRequest()
      ->attributes->get('_api_pagination');

    $totalItems = $object instanceof Paginator ? $object->count() : 0;

    $currentPage = (int) ($paginationParam['number'] ?? 1);
    $itemsPerPage = (int) ($paginationParam['size'] ?? 10);
    $totalPage = (int) ceil($totalItems / max($itemsPerPage, 1));
    $lastPage = max($totalPage, 1);

    return [$currentPage, $itemsPerPage, $lastPage, $totalItems, $totalPage];
  }

  private function createPaginationLink(?int $page = null): string
  {
    $attributes = $this->requestStack->getCurrentRequest()->attributes;
    $route = $attributes->get('_route');
    $params = $attributes->get('_route_params');

    if ($page) {
      $params['page'] = ['number' => $page];
    }

    $link = $this->urlGenerator->generate($route, $params);

    return urldecode($link);
  }

  /**
   * Normalizes each element of the collection and assembles the top-level
   * "data" array, merging every element's "included" resources along the
   * way.
   */
  private function getItemsData(
    iterable $object,
    string $format,
    array $context
  ): array {
    $data = ['data' => []];

    foreach ($object as $obj) {
      $item = $this->normalizer->normalize($obj, $format, $context);

      if (!is_array($item)) {
        throw new UnexpectedValueException('Expected item to be an array');
      }

      if (!isset($item['data'])) {
        throw new UnexpectedValueException(
          'The JSON API document must contain a "data" key.'
        );
      }

      $data['data'][] = $item['data'];

      if (isset($item['included'])) {
        $data['included'] = array_values(
          array_unique(
            array_merge($data['included'] ?? [], $item['included']),
            SORT_REGULAR
          )
        );
      }
    }

    return $data;
  }

  /**
   * Normalizes a plain iterable into a flat array of normalized elements,
   * used when the collection is nested inside another resource (e.g. a
   * to-many relationship) rather than being the top-level document.
   */
  private function normalizeRawCollection(
    iterable $object,
    string $format,
    array $context = []
  ): array|\ArrayObject {
    if (
      !$object &&
      ($context[Serializer::EMPTY_ARRAY_AS_OBJECT] ?? false) &&
      is_array($object)
    ) {
      return new \ArrayObject();
    }

    $data = [];
    foreach ($object as $index => $obj) {
      $data[$index] = $this->normalizer->normalize($obj, $format, $context);
    }

    return $data;
  }
}

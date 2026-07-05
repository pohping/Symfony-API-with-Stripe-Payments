<?php

declare(strict_types=1);

namespace App\Serializer;

use App\Attributes\Meta;
use ArrayObject;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\ResultSetMapping;
use LogicException;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\PropertyInfo\PropertyTypeExtractorInterface;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Exception\UnexpectedValueException;
use Symfony\Component\Serializer\Mapping\ClassDiscriminatorResolverInterface;
use Symfony\Component\Serializer\Mapping\Factory\ClassMetadataFactoryInterface;
use Symfony\Component\Serializer\NameConverter\NameConverterInterface;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Normalizes/denormalizes a single resource (entity) to/from the JSON:API
 * "data" resource object shape: {id, type, attributes, relationships}.
 *
 * Relationships that resolve to other resource classes are normalized as
 * resource identifier objects ({type, id}) by default, and are only fully
 * populated / added to the top-level "included" array when explicitly
 * requested via the "api_included" context option.
 */
final class ItemNormalizer
extends AbstractObjectNormalizer implements
  DenormalizerInterface,
  DenormalizerAwareInterface
{
  use DenormalizerAwareTrait;

  public const FORMAT = 'jsonapi';

  public function __construct(
    ClassMetadataFactoryInterface $classMetadataFactory,
    NameConverterInterface $nameConverter,
    private PropertyTypeExtractorInterface $propertyTypeExtractor,
    ClassDiscriminatorResolverInterface $classDiscriminatorResolver,
    private PropertyAccessorInterface $propertyAccessor,
    private EntityManagerInterface $entityManager
  ) {
    parent::__construct(
      $classMetadataFactory,
      $nameConverter,
      $propertyTypeExtractor,
      $classDiscriminatorResolver,
      null,
      []
    );
  }

  public function supportsNormalization(
    mixed $data,
    ?string $format = null,
    array $context = []
  ): bool {
    return self::FORMAT === $format &&
      (isset($context['is_resource_object']) ||
        ($this->isResourceClass($data) &&
          parent::supportsNormalization($data, $format)));
  }

  /**
   * {@inheritDoc}
   *
   * Support depends on the object's resolved doctrine metadata (via
   * isResourceClass()) and on context flags such as "is_resource_object",
   * not purely on the PHP type, so results aren't safely cacheable by
   * type.
   */
  public function getSupportedTypes(?string $format): array
  {
    return [
      'object' => false,
    ];
  }

  public function normalize(
    mixed $object,
    ?string $format = null,
    array $context = []
  ): array|string|int|float|bool|ArrayObject|null {
    unset($context['is_resource_object']);

    if (!isset($context['cache_key'])) {
      $context['cache_key'] = $this->getCacheKey($format, $context);
    }

    // FIXME: null date time
    if ($object === null) {
      return ['data' => null];
    }

    $resourceClass = $this->getRealClassName($object);
    if (!isset($context['resource_class'])) {
      $context['resource_class'] = $resourceClass;
    }

    if ($this->isResourceClass($resourceClass)) {
      $resourceClass = $this->getResourceClass(
        $object,
        $context['resource_class']
      );
    }

    $identifier = $this->getResourceIdentifier($object);

    $context['iri'] = $identifier;
    $context['api_normalize'] = true;
    $context['api_sub_level'] = true;

    $data = parent::normalize($object, $format, $context);
    if (!is_array($data)) {
      return $data;
    }

    // Get and populate relations
    $allRelationshipsData = $this->getComponents(
      $object,
      $format,
      $context
    )['relationships'];

    $relationshipsData = $this->getPopulatedRelations(
      $object,
      $format,
      $context,
      $allRelationshipsData
    );

    $includedResourcesData = $this->getRelatedResources(
      $object,
      $format,
      $context,
      $allRelationshipsData
    );

    $resourceData = [
      'id' => $context['iri'] ?? $object->getId(),
      'type' => $this->getResourceShortName($resourceClass),
    ];

    if ($data) {
      $resourceData['attributes'] = $data;
    }

    if ($relationshipsData) {
      $resourceData['relationships'] = $relationshipsData;
    }

    $document = ['data' => $resourceData];

    if ($includedResourcesData) {
      $document['included'] = $includedResourcesData;
    }

    return $document;
  }

  public function supportsDenormalization(
    mixed $data,
    string $type,
    ?string $format = null,
    array $context = []
  ): bool {
    return $format === self::FORMAT &&
      ($this->isResourceClass($type) || $this->isModelClass($type)) &&
      isset($data['data']);
  }

  private function isModelClass(string $class): bool
  {
    return str_starts_with($class, 'App\Model');
  }

  /**
   * {@inheritDoc}
   */
  public function denormalize(
    mixed $data,
    string $class,
    ?string $format = null,
    array $context = []
  ): mixed {
    if (
      !isset($context[static::OBJECT_TO_POPULATE]) &&
      isset($data['data']['id'])
    ) {
      $relatedObject = $this->getResourceFromIri(
        $data['data']['id'],
        $class
      );

      if ($relatedObject === null) {
        throw new \RuntimeException(
          'No ' . $data['data']['type'] . ' found for id ' . $data['data']['id']
        );
      }

      $context[static::OBJECT_TO_POPULATE] = $relatedObject;
    }

    $dataToDenormalize = array_merge(
      $data['data']['attributes'] ?? [],
      $data['data']['relationships'] ?? []
    );

    return parent::denormalize($dataToDenormalize, $class, $format, $context);
  }

  private function getResourceFromIri(string $id, string $class)
  {
    return $this->entityManager->getRepository($class)->find($id);
  }

  /**
   * {@inheritDoc}
   */
  protected function getAttributeValue(
    object $object,
    string $attribute,
    ?string $format = null,
    array $context = []
  ): mixed {
    $attributeValue = $this->propertyAccessor->getValue($object, $attribute);
    $type = $this->propertyTypeExtractor->getType(
      $context['resource_class'],
      $attribute
    )[0] ?? null;

    // To-many relationship: normalize as a collection of resource
    // identifiers (or fully populated resources when included).
    if (
      $type &&
      $type->isCollection() &&
      ($collectionValueType = $type->getCollectionValueTypes()[0] ?? null) &&
      ($className = $collectionValueType->getClassName()) &&
      $this->isResourceClass($className)
    ) {
      if (!is_iterable($attributeValue)) {
        throw new UnexpectedValueException(
          'Unexpected non-iterable value for to-many relation.'
        );
      }

      $resourceClass = $this->getResourceClass($attributeValue, $className);
      $childContext = $this->createChildContext($context, $attribute, $format);
      unset($childContext['iri'], $childContext['resource_class']);

      return $this->normalizeCollectionOfRelations(
        $attributeValue,
        $resourceClass,
        $format,
        $childContext
      );
    }

    // To-one relationship: normalize as a single resource identifier
    // (or fully populated resource when included).
    if (
      $type &&
      ($className = $type->getClassName()) &&
      $this->isResourceClass($className)
    ) {
      if (!\is_object($attributeValue) && null !== $attributeValue) {
        throw new UnexpectedValueException(
          'Unexpected non-object value for to-one relation.'
        );
      }

      $resourceClass = $this->getResourceClass($attributeValue, $className);
      $childContext = $this->createChildContext($context, $attribute, $format);
      $childContext['resource_class'] = $resourceClass;

      unset($childContext['iri']);

      return $this->normalizeRelation(
        $attributeValue,
        $resourceClass,
        $format,
        $childContext
      );
    }

    // Plain attribute.
    if (!$this->serializer instanceof NormalizerInterface) {
      throw new LogicException(
        \sprintf(
          'The injected serializer must be an instance of "%s".',
          NormalizerInterface::class
        )
      );
    }

    unset($context['resource_class']);

    if ($type && $type->getClassName()) {
      $childContext = $this->createChildContext($context, $attribute, $format);
      unset($childContext['iri']);

      return $this->serializer->normalize($attributeValue, $format, $childContext);
    }


    return $this->serializer->normalize($attributeValue, $format, $context);
  }

  private function normalizeCollectionOfRelations(
    iterable $attributeValue,
    string $resourceClass,
    string $format,
    array $context
  ): array {
    $value = [];

    foreach ($attributeValue as $index => $obj) {
      if (!\is_object($obj) && null !== $obj) {
        throw new UnexpectedValueException(
          'Unexpected non-object element in to-many relation.'
        );
      }

      $value[$index] = $this->normalizeRelation($obj, $resourceClass, $format, $context);
    }

    return $value;
  }

  private function normalizeRelation(
    ?object $relatedObject,
    string $resourceClass,
    string $format,
    array $context
  ) {
    $context['is_resource_object'] = true;
    $identifier = null;

    if (null !== $relatedObject) {
      $identifier = $this->getResourceIdentifier($relatedObject);
      $context['iri'] = $identifier;

      if (isset($context['resources'])) {
        $context['resources'][$identifier] = $identifier;
      }
    }

    // Null relation, or a relation that should be fully populated
    // (included): delegate to the normal normalize() flow.
    if (null === $relatedObject || isset($context['api_included'])) {
      if (!$this->serializer instanceof NormalizerInterface) {
        throw new LogicException(
          \sprintf(
            'The injected serializer must be an instance of "%s".',
            NormalizerInterface::class
          )
        );
      }
      /** @var NormalizerInterface $normalizer */
      $normalizer = $this->serializer;

      $normalizedRelatedObject = $normalizer->normalize(
        $relatedObject,
        $format,
        $context
      );

      if (
        !is_string($normalizedRelatedObject) &&
        !is_array($normalizedRelatedObject) &&
        !$normalizedRelatedObject instanceof ArrayObject &&
        null !== $normalizedRelatedObject
      ) {
        throw new UnexpectedValueException(
          'Expected normalized relation to be an resource identifier, array, Array Object or null'
        );
      }

      return $normalizedRelatedObject;
    }

    // Otherwise, a bare resource identifier is enough.
    return [
      'data' => [
        'type' => $this->getResourceShortName($resourceClass),
        'id' => $identifier,
      ],
    ];
  }

  /**
   * Splits an object's serializable attributes into plain "attributes"
   * versus "relationships" (to-one/to-many properties whose target is a
   * resource class), for JSON:API purposes.
   */
  private function getComponents(
    object $object,
    string $format,
    array $context
  ): array {
    $attributes = parent::getAttributes($object, $format, $context);
    $components = [
      'links' => [],
      'relationships' => [],
      'attributes' => [],
      'meta' => [],
    ];

    foreach ($attributes as $attribute) {
      // Skip primary id field
      if ('id' === $attribute) {
        continue;
      }

      $type = $this->propertyTypeExtractor->getType(
        $context['resource_class'],
        $attribute
      )[0] ?? null;
      $isOne = $isMany = false;

      if (null !== $type) {
        if ($type->isCollection()) {
          $collectionValueType = $type->getCollectionValueTypes()[0] ?? null;
          $isMany =
            $collectionValueType &&
            ($className = $collectionValueType->getClassName()) &&
            $this->isResourceClass($className);
        } else {
          $isOne =
            ($className = $type->getClassName()) &&
            $this->isResourceClass($className);
        }
      }

      if (!isset($className) || (!$isOne && !$isMany)) {
        $components['attributes'][] = $attribute;

        continue;
      }

      $components['relationships'][] = [
        'name' => $attribute,
        'type' => $this->getResourceShortName($className),
        'cardinality' => $isOne ? 'one' : 'many',
      ];
    }

    return $components;
  }

  /**
   * {@inheritDoc}
   */
  protected function getAttributes(
    object $object,
    ?string $format,
    array $context
  ): array {
    return $this->getComponents($object, $format, $context)['attributes'];
  }

  /**
   * Resolves the result of a property's #[Meta] attribute, if any: a
   * native SQL query run against the entity's own field values, used to
   * attach computed metadata to a relationship.
   */
  private function getPropertyMeta(object $object, string $property)
  {
    $class = $this->getRealClassName($object);
    $reflectionProp = new \ReflectionProperty($class, $property);
    $meta = $reflectionProp->getAttributes(Meta::class)[0] ?? null;

    if (!$meta) {
      return null;
    }

    $rsm = new ResultSetMapping();

    foreach ($meta->getArguments()['scalarResult'] as $field => $type) {
      $rsm->addScalarResult($field, $field, $type);
    }

    $query = $this->entityManager->createNativeQuery(
      $meta->getArguments()['query'],
      $rsm
    );

    foreach ($meta->getArguments()['params'] as $param) {
      [$key, $field, $type] = $param;

      $value = $this->propertyAccessor->getValue($object, $field);

      $query->setParameter($key, $value, $type);
    }

    return $query->getOneOrNullResult();
  }

  /**
   * Builds the "relationships" block: for each relationship, either a bare
   * resource identifier ({data: {type, id}}) or, for to-many relations, a
   * list of such identifiers.
   */
  private function getPopulatedRelations(
    object $object,
    string $format,
    array $context,
    array $relationships
  ): array {
    $data = [];

    if (!isset($context['resource_class'])) {
      return $data;
    }

    unset($context['api_included']);

    foreach ($relationships as $relationshipDataArray) {
      $relationshipName = $relationshipDataArray['name'];

      // TODO: links
      $meta = $this->getPropertyMeta($object, $relationshipName);
      if ($meta) {
        $data[$relationshipName]['meta'] = $meta;
      }

      $attributeValue = $this->getAttributeValue(
        $object,
        $relationshipName,
        $format,
        $context
      );

      if (!$attributeValue) {
        $data[$relationshipName]['data'] = $attributeValue;

        continue;
      }

      // To-one relationship
      if ('one' === $relationshipDataArray['cardinality']) {
        unset($attributeValue['data']['attribute']);
        $data[$relationshipName] = $attributeValue;

        continue;
      }

      // To-many relationship
      foreach ($attributeValue as $attributeValueElement) {
        if (!isset($attributeValueElement['data'])) {
          throw new UnexpectedValueException(
            sprintf(
              'The JSON API attribute \'%s\' must contain a "data" key.',
              $relationshipName
            )
          );
        }

        unset($attributeValueElement['data']['attributes']);
        $data[$relationshipName]['data'][] = $attributeValueElement['data'];
      }
    }

    return $data;
  }

  /**
   * Populates the top-level "included" array with fully normalized
   * related resources, for relationships explicitly requested via the
   * "api_included" context option (dot-path notation for nested
   * relations, e.g. "author.publisher").
   */
  private function getRelatedResources(
    object $object,
    string $format,
    array $context,
    array $relationships
  ): array {
    if (!isset($context['api_included'])) {
      return [];
    }

    $included = [];

    foreach ($relationships as $relationshipDataArray) {
      $relationshipName = $relationshipDataArray['name'];

      if (!$this->shouldIncludeRelation($relationshipName, $context)) {
        continue;
      }

      $relationContext = $context;
      $relationContext['api_included'] = $this->getIncludedNestedResources(
        $relationshipName,
        $context
      );

      $attributeValue = $this->getAttributeValue(
        $object,
        $relationshipName,
        $format,
        $relationContext
      );

      if (!$attributeValue) {
        continue;
      }

      // Normalize both to-one and to-many relations as a list so they
      // can be processed uniformly below.
      $attributeValues = 'one' === $relationshipDataArray['cardinality']
        ? [$attributeValue]
        : $attributeValue;

      foreach ($attributeValues as $attributeValueElement) {
        if (!isset($attributeValueElement['data'])) {
          continue;
        }

        $this->addIncluded($attributeValueElement['data'], $included, $context);

        if (
          isset($attributeValueElement['included']) &&
          is_array($attributeValueElement['included'])
        ) {
          foreach ($attributeValueElement['included'] as $include) {
            $this->addIncluded($include, $included, $context);
          }
        }
      }
    }

    return $included;
  }

  /**
   * Adds a resource to the "included" array if it isn't already present,
   * and records it in $context so later siblings don't duplicate it.
   */
  private function addIncluded(
    array $data,
    array &$included,
    array &$context
  ): void {
    if (
      isset($data['id']) &&
      !\in_array($data['id'], $context['api_included_resources'] ?? [], true)
    ) {
      $included[] = $data;
      $context['api_included_resources'][] = $data['id'];
    }
  }

  private function shouldIncludeRelation(
    string $relationshipName,
    array $context
  ): bool {
    return \in_array($relationshipName, $context['api_included'], true) ||
      \count($this->getIncludedNestedResources($relationshipName, $context)) > 0;
  }

  /**
   * Returns the names of the nested resources from a path relationship.
   */
  private function getIncludedNestedResources(
    string $relationshipName,
    array $context
  ): array {
    $filtered = array_filter(
      $context['api_included'] ?? [],
      static fn(string $included): bool => str_starts_with(
        $included,
        $relationshipName . '.'
      )
    );

    return array_map(
      static fn(string $nested): string => substr(
        $nested,
        strpos($nested, '.') + 1
      ),
      $filtered
    );
  }

  private function getResourceShortName(object|string $objectOrClass): string
  {
    $reflClass = new \ReflectionClass($objectOrClass);

    return lcfirst($reflClass->getShortName());
  }

  private function getResourceIdentifier(object $object): string|null
  {
    $value = null;

    try {
      $attribute = $this->entityManager
        ->getClassMetadata($this->getRealClassName($object))
        ->getSingleIdentifierFieldName();

      $value = $this->propertyAccessor->getValue($object, $attribute);
    } catch (\Exception $e) {
      // Not an entity, or no identifiable single-id field: no
      // resource identifier can be resolved.
    }

    return $value;
  }

  protected function extractAttributes(
    object $object,
    ?string $format = null,
    array $context = []
  ): array {
    return [];
  }

  protected function setAttributeValue(
    object $object,
    string $attribute,
    mixed $value,
    ?string $format = null,
    array $context = []
  ): void {
    try {
      $this->propertyAccessor->setValue($object, $attribute, $value);
    } catch (NotNormalizableValueException $exception) {
      // Properties not found are ignored
    }
  }

  private function getResourceClass(
    mixed $value,
    ?string $resourceClass = null
  ): string {
    $objectClass = $this->getRealClassName($value) ?? null;
    $actualClass =
      $objectClass &&
      (!$value instanceof \Traversable || $this->isResourceClass($objectClass))
      ? $objectClass
      : null;

    return $actualClass ?? $resourceClass;
  }

  private function isResourceClass(mixed $objectOrClass): bool
  {
    $className = $this->getRealClassName($objectOrClass);

    if (!$className || !class_exists($className)) {
      return false;
    }

    return !$this->entityManager
      ->getMetadataFactory()
      ->isTransient($className);
  }

  private function getRealClassName(mixed $objectOrClass): string|null
  {
    if (\is_object($objectOrClass)) {
      return ClassUtils::getClass($objectOrClass);
    } elseif (\is_string($objectOrClass)) {
      return ClassUtils::getRealClass($objectOrClass);
    }

    return null;
  }

  /**
   * Builds the cache key for the attributes cache.
   *
   * The key must be different for every option in the context that could
   * change which attributes should be handled.
   */
  private function getCacheKey(?string $format, array $context): bool|string
  {
    foreach (
      $context[static::EXCLUDE_FROM_CACHE_KEY] ??
        $this->defaultContext[static::EXCLUDE_FROM_CACHE_KEY]
      as $key
    ) {
      unset($context[$key]);
    }
    unset($context[static::EXCLUDE_FROM_CACHE_KEY]);
    unset($context[static::OBJECT_TO_POPULATE]);
    unset($context['cache_key']); // avoid artificially different keys

    try {
      return md5(
        $format .
          serialize([
            'context' => $context,
            'ignored' =>
            $context[static::IGNORED_ATTRIBUTES] ??
              $this->defaultContext[static::IGNORED_ATTRIBUTES],
          ])
      );
    } catch (\Exception $e) {
      // The context cannot be serialized, skip the cache
      return false;
    }
  }
}

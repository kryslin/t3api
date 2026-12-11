<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Service;

use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\Delete;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Attribute\Operation\GetCollection;
use SourceBroker\T3api\Attribute\Operation\Operation;
use SourceBroker\T3api\Attribute\Operation\Patch;
use SourceBroker\T3api\Attribute\Operation\Post;
use SourceBroker\T3api\Attribute\Operation\Put;

/**
 * Creates configuration objects (`ApiResource`, operations, settings) from arrays, e.g. read from YAML. Keys are
 * named arguments of the constructor, values of arguments typed with a class are mapped to that class.
 */
class ConfigurationMapper
{
    /**
     * Operation types which can be used by short name
     */
    public const OPERATION_TYPES = [
        'Get' => Get::class,
        'GetCollection' => GetCollection::class,
        'Post' => Post::class,
        'Put' => Put::class,
        'Patch' => Patch::class,
        'Delete' => Delete::class,
    ];

    /**
     * @param string $location Where the configuration comes from, used in exception messages
     * @throws \InvalidArgumentException
     */
    public function mapApiResource(mixed $configuration, string $location): ApiResource
    {
        $configuration = $this->assertArray($configuration, $location, '');
        $configuration['operations'] = $this->mapOperations($configuration['operations'] ?? [], $location);

        return $this->map(ApiResource::class, $configuration, $location);
    }

    /**
     * @template T of object
     * @param class-string<T> $className
     * @param string $location Where the configuration comes from, used in exception messages
     * @param string $path Path of the configuration inside the location, used in exception messages
     * @return T
     * @throws \InvalidArgumentException
     */
    public function map(string $className, mixed $configuration, string $location, string $path = ''): object
    {
        $configuration = $this->assertArray($configuration, $location, $path);
        $parameters = [];
        foreach ((new \ReflectionClass($className))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $parameters[$parameter->getName()] = $parameter;
        }

        $unknownKeys = array_diff(array_keys($configuration), array_keys($parameters));
        if ($unknownKeys !== []) {
            throw $this->createException(
                $location,
                $path,
                sprintf(
                    'unknown keys `%s`. Known keys: `%s`.',
                    implode('`, `', $unknownKeys),
                    implode('`, `', array_keys($parameters))
                ),
                1797017861301
            );
        }

        $arguments = [];
        foreach ($configuration as $key => $value) {
            $arguments[$key] = $this->mapArgument($parameters[$key], $value, $location, $this->joinPath($path, (string)$key));
        }

        try {
            return new $className(...$arguments);
        } catch (\InvalidArgumentException|\Error $exception) {
            throw $this->createException($location, $path, $exception->getMessage(), 1797017861302, $exception);
        }
    }

    /**
     * @return Operation[]
     * @throws \InvalidArgumentException
     */
    protected function mapOperations(mixed $operations, string $location): array
    {
        if (!is_array($operations) || !array_is_list($operations)) {
            throw $this->createException($location, 'operations', 'has to be a list.', 1797017861303);
        }

        $mappedOperations = [];
        foreach ($operations as $index => $operation) {
            $path = 'operations[' . $index . ']';
            $operation = $this->assertArray($operation, $location, $path);
            $type = $operation['type'] ?? null;
            unset($operation['type']);
            $mappedOperations[] = $this->map($this->getOperationClassName($type, $location, $path), $operation, $location, $path);
        }

        return $mappedOperations;
    }

    /**
     * @return class-string<Operation>
     * @throws \InvalidArgumentException
     */
    protected function getOperationClassName(mixed $type, string $location, string $path): string
    {
        $className = is_string($type) ? (self::OPERATION_TYPES[$type] ?? ltrim($type, '\\')) : null;

        if ($className === null || !is_subclass_of($className, Operation::class)) {
            throw $this->createException(
                $location,
                $path,
                sprintf(
                    '`type` has to be one of `%s` or a class extending `%s`, `%s` given.',
                    implode('`, `', array_keys(self::OPERATION_TYPES)),
                    Operation::class,
                    is_string($type) ? $type : get_debug_type($type)
                ),
                1797017861304
            );
        }

        return $className;
    }

    /**
     * @throws \InvalidArgumentException
     */
    protected function mapArgument(\ReflectionParameter $parameter, mixed $value, string $location, string $path): mixed
    {
        $type = $parameter->getType();

        if ($value !== null && $type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
            return $value instanceof ($type->getName()) ? $value : $this->map($type->getName(), $value, $location, $path);
        }

        if ($type !== null && !$this->matchesType($type, $value)) {
            throw $this->createException(
                $location,
                $path,
                sprintf('has to be of type `%s`, `%s` given.', $type, get_debug_type($value)),
                1797017861305
            );
        }

        return $value;
    }

    protected function matchesType(\ReflectionType $type, mixed $value): bool
    {
        $types = $type instanceof \ReflectionUnionType ? $type->getTypes() : [$type];

        foreach ($types as $namedType) {
            if (!$namedType instanceof \ReflectionNamedType) {
                continue;
            }

            $matches = match ($namedType->getName()) {
                'mixed' => true,
                'null' => $value === null,
                'array' => is_array($value),
                'string' => is_string($value),
                'int' => is_int($value),
                'float' => is_float($value) || is_int($value),
                'bool' => is_bool($value),
                default => is_object($value) && $value instanceof ($namedType->getName()),
            };

            if ($matches || ($value === null && $namedType->allowsNull())) {
                return true;
            }
        }

        return false;
    }

    /**
     * @throws \InvalidArgumentException
     */
    protected function assertArray(mixed $configuration, string $location, string $path): array
    {
        if ($configuration === null) {
            return [];
        }

        if (!is_array($configuration)) {
            throw $this->createException(
                $location,
                $path,
                sprintf('has to be an array, `%s` given.', get_debug_type($configuration)),
                1797017861306
            );
        }

        return $configuration;
    }

    protected function joinPath(string $path, string $key): string
    {
        return $path === '' ? $key : $path . '.' . $key;
    }

    protected function createException(
        string $location,
        string $path,
        string $message,
        int $code,
        ?\Throwable $previous = null
    ): \InvalidArgumentException {
        return new \InvalidArgumentException(
            sprintf(
                'Configuration of %s is invalid%s: %s',
                $location,
                $path === '' ? '' : ' at `' . $path . '`',
                $message
            ),
            $code,
            $previous
        );
    }
}

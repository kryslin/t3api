<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use Rector\Naming\Naming\UseImportsResolver;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\RuleDefinition;
use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\Delete;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Attribute\Operation\GetCollection;
use SourceBroker\T3api\Attribute\Operation\Patch;
use SourceBroker\T3api\Attribute\Operation\Post;
use SourceBroker\T3api\Attribute\Operation\Put;
use SourceBroker\T3api\Attribute\Settings\CacheInvalidation;
use SourceBroker\T3api\Attribute\Settings\Pagination;
use SourceBroker\T3api\Attribute\Settings\Persistence;
use SourceBroker\T3api\Attribute\Settings\ResponseCache;
use SourceBroker\T3api\Attribute\Settings\Upload;

/**
 * Migrates `ApiResource` attributes of t3api 5.x (arrays in `collectionOperations`, `itemOperations` and
 * `attributes`) to operation and settings objects. Attributes which can not be migrated statically (values of
 * operations or settings which are not array literals, operation methods without a class) are left unchanged,
 * unknown keys are kept as named arguments, so PHP reports them.
 *
 * Not loaded by TYPO3, only by Rector.
 */
final class ApiResourceArrayToObjectsRector extends AbstractRector
{
    private const OPERATION_CLASSES = [
        'collection' => ['GET' => GetCollection::class, 'POST' => Post::class],
        'item' => ['GET' => Get::class, 'PUT' => Put::class, 'PATCH' => Patch::class, 'DELETE' => Delete::class],
    ];

    /**
     * Old operation keys => argument names, in the order of the constructor arguments
     */
    private const OPERATION_ARGUMENTS = [
        'path' => 'path',
        'security' => 'security',
        'security_post_denormalize' => 'securityPostDenormalize',
        'normalizationContext' => 'normalizationContext',
        'denormalizationContext' => 'denormalizationContext',
        'defaults' => 'defaults',
        'requirements' => 'requirements',
    ];

    /**
     * Old keys of `attributes` => argument names of `Pagination`
     */
    private const PAGINATION_ARGUMENTS = [
        'pagination_enabled' => 'enabled',
        'pagination_client_enabled' => 'clientEnabled',
        'pagination_items_per_page' => 'itemsPerPage',
        'maximum_items_per_page' => 'maximumItemsPerPage',
        'pagination_client_items_per_page' => 'clientItemsPerPage',
        'enabled_parameter_name' => 'enabledParameterName',
        'items_per_page_parameter_name' => 'itemsPerPageParameterName',
        'page_parameter_name' => 'pageParameterName',
    ];

    /**
     * Keys of `attributes` => settings classes
     */
    private const SETTINGS_CLASSES = [
        'cache' => ResponseCache::class,
        'cacheInvalidation' => CacheInvalidation::class,
        'persistence' => Persistence::class,
        'upload' => Upload::class,
    ];

    /**
     * Arguments of settings which were cast in t3api 5.x, so literals of other types worked
     */
    private const BOOL_ARGUMENTS = [
        Pagination::class => ['enabled', 'clientEnabled', 'clientItemsPerPage'],
        ResponseCache::class => ['enabled'],
    ];

    private const INT_ARGUMENTS = [
        Pagination::class => ['itemsPerPage', 'maximumItemsPerPage'],
        ResponseCache::class => ['lifetime'],
        Persistence::class => ['recursive'],
    ];

    /**
     * Arguments of `ApiResource` of t3api 5.x in the order of the constructor
     */
    private const LEGACY_ARGUMENTS = ['collectionOperations', 'itemOperations', 'attributes'];

    public function __construct(private readonly UseImportsResolver $useImportsResolver) {}

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Change array configuration of t3api `ApiResource` to operation and settings objects',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
#[ApiResource(
    collectionOperations: ['get' => ['path' => '/books']],
    itemOperations: ['get' => ['path' => '/books/{id}']],
    attributes: ['pagination_items_per_page' => 20, 'cache' => ['lifetime' => 3600]],
)]
class Book {}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
#[ApiResource(
    operations: [
        new \SourceBroker\T3api\Attribute\Operation\GetCollection(path: '/books'),
        new \SourceBroker\T3api\Attribute\Operation\Get(path: '/books/{id}'),
    ],
    pagination: new \SourceBroker\T3api\Attribute\Settings\Pagination(itemsPerPage: 20),
    cache: new \SourceBroker\T3api\Attribute\Settings\ResponseCache(lifetime: 3600),
)]
class Book {}
CODE_SAMPLE
                ),
            ]
        );
    }

    public function getNodeTypes(): array
    {
        return [Attribute::class];
    }

    /**
     * @param Attribute $node
     */
    public function refactor(Node $node): ?Node
    {
        if (!$this->isApiResource($node->name)) {
            return null;
        }

        $args = $this->migrateApiResource($node);
        if ($args === null) {
            return null;
        }

        $node->args = $args;

        // Attributes created by another rule in the same run have no scope, which can not be refreshed, and the file
        // is already changed by that rule
        return $node->hasAttribute(AttributeKey::SCOPE) ? $node : null;
    }

    /**
     * Names of attributes created by `AnnotationToAttributeRector` in the same run are not resolved yet, e.g.
     * `T3api\ApiResource` with an alias of the imported namespace, so they are resolved with the imports of the file
     */
    private function isApiResource(Name $name): bool
    {
        if ($this->isName($name, ApiResource::class)) {
            return true;
        }

        if ($name instanceof FullyQualified || $name->hasAttribute(AttributeKey::NAMESPACED_NAME)) {
            return false;
        }

        foreach ($this->useImportsResolver->resolve() as $use) {
            foreach ($use->uses as $useItem) {
                if (strcasecmp($useItem->getAlias()->toString(), $name->getFirst()) === 0) {
                    $resolvedName = Name::concat(
                        $this->useImportsResolver->resolvePrefix($use) . $useItem->name->toString(),
                        $name->slice(1)
                    );

                    return $resolvedName?->toString() === ApiResource::class;
                }
            }
        }

        return false;
    }

    /**
     * @return Arg[]|null
     */
    private function migrateApiResource(Attribute $attribute): ?array
    {
        $legacyArgs = [];
        $argsBefore = [];
        $argsAfter = [];
        foreach ($attribute->args as $position => $arg) {
            if ($arg->unpack || $arg->byRef) {
                return null;
            }

            $name = $arg->name?->toString() ?? self::LEGACY_ARGUMENTS[$position] ?? null;
            if (in_array($name, self::LEGACY_ARGUMENTS, true)) {
                $legacyArgs[$name] = $arg->value;
            } elseif ($arg->name instanceof Identifier) {
                if ($legacyArgs === []) {
                    $argsBefore[] = $arg;
                } else {
                    $argsAfter[] = $arg;
                }
            } else {
                return null;
            }
        }

        if ($legacyArgs === []) {
            return null;
        }

        $operations = [];
        foreach (['collection' => 'collectionOperations', 'item' => 'itemOperations'] as $type => $argName) {
            if (!isset($legacyArgs[$argName])) {
                continue;
            }

            $items = $this->getStringKeyedItems($legacyArgs[$argName]);
            if ($items === null) {
                return null;
            }

            foreach ($items as $key => $value) {
                $operation = $this->createOperation($type, $key, $value);
                if ($operation === null) {
                    return null;
                }

                $operations[] = $operation;
            }
        }

        $args = [];
        if ($operations !== []) {
            $operationsArray = new Array_(array_map(static fn(New_ $operation): Node\ArrayItem => new Node\ArrayItem($operation), $operations));
            $operationsArray->setAttribute(AttributeKey::NEWLINED_ARRAY_PRINT, true);
            $args[] = $this->createArg('operations', $operationsArray);
        }

        if (isset($legacyArgs['attributes'])) {
            $settingsArgs = $this->createSettingsArgs($legacyArgs['attributes']);
            if ($settingsArgs === null) {
                return null;
            }

            array_push($args, ...$settingsArgs);
        }

        return [...$argsBefore, ...$args, ...$argsAfter];
    }

    private function createOperation(string $type, string $key, Expr $value): ?New_
    {
        $items = $this->getStringKeyedItems($value);
        if ($items === null) {
            return null;
        }

        $method = 'GET';
        if (isset($items['method'])) {
            if (!$items['method'] instanceof String_) {
                return null;
            }

            $method = strtoupper($items['method']->value);
            unset($items['method']);
        }

        $className = self::OPERATION_CLASSES[$type][$method] ?? null;
        if ($className === null) {
            return null;
        }

        $args = [];
        foreach (self::OPERATION_ARGUMENTS as $oldKey => $argName) {
            if (isset($items[$oldKey])) {
                if (!in_array($argName, ['defaults', 'requirements'], true) || !$this->isEmptyArray($items[$oldKey])) {
                    $args[$argName] = $this->createArg($argName, $items[$oldKey]);
                }

                unset($items[$oldKey]);
            }

            if ($argName === 'path' && $key !== strtolower($method)) {
                $args['name'] = $this->createArg('name', new String_($key));
            }
        }

        if (isset($items['attributes'])) {
            $settingsArgs = $this->createSettingsArgs($items['attributes']);
            if ($settingsArgs === null) {
                return null;
            }

            array_push($args, ...$settingsArgs);
            unset($items['attributes']);
        }

        foreach ($items as $unknownKey => $unknownValue) {
            if (!$this->isValidArgumentName($unknownKey)) {
                return null;
            }

            $args[] = $this->createArg($unknownKey, $unknownValue);
        }

        return new New_(new FullyQualified($className), array_values($args));
    }

    /**
     * @return Arg[]|null
     */
    private function createSettingsArgs(Expr $attributes): ?array
    {
        $items = $this->getStringKeyedItems($attributes);
        if ($items === null) {
            return null;
        }

        $paginationItems = [];
        $settings = [];
        $unknownArgs = [];
        foreach ($items as $key => $value) {
            if (isset(self::PAGINATION_ARGUMENTS[$key])) {
                $paginationItems[self::PAGINATION_ARGUMENTS[$key]] = $value;
            } elseif (isset(self::SETTINGS_CLASSES[$key])) {
                $settingsItems = $this->getStringKeyedItems($value);
                if ($settingsItems === null) {
                    return null;
                }

                if ($settingsItems !== []) {
                    $settings[$key] = $this->createSettings(self::SETTINGS_CLASSES[$key], $settingsItems);
                    if ($settings[$key] === null) {
                        return null;
                    }
                }
            } elseif ($this->isValidArgumentName($key)) {
                $unknownArgs[] = $this->createArg($key, $value);
            } else {
                return null;
            }
        }

        $args = [];
        if ($paginationItems !== []) {
            $pagination = $this->createSettings(Pagination::class, $paginationItems);
            if ($pagination === null) {
                return null;
            }

            $args[] = $this->createArg('pagination', $pagination);
        }

        foreach ($settings as $key => $setting) {
            $args[] = $this->createArg($key, $setting);
        }

        return [...$args, ...$unknownArgs];
    }

    /**
     * @param class-string $className
     * @param array<string, Expr> $items
     */
    private function createSettings(string $className, array $items): ?New_
    {
        $args = [];
        foreach ($items as $key => $value) {
            if (!$this->isValidArgumentName($key)) {
                return null;
            }

            if (in_array($key, self::BOOL_ARGUMENTS[$className] ?? [], true)) {
                $value = $this->castToBool($value);
            } elseif (in_array($key, self::INT_ARGUMENTS[$className] ?? [], true)) {
                $value = $this->castToInt($value);
            }

            $args[] = $this->createArg($key, $value);
        }

        return new New_(new FullyQualified($className), $args);
    }

    /**
     * Items of an array literal with string keys, `null` when the expression is not such an array
     *
     * @return array<string, Expr>|null
     */
    private function getStringKeyedItems(Expr $expr): ?array
    {
        if (!$expr instanceof Array_) {
            return null;
        }

        $items = [];
        foreach ($expr->items as $item) {
            if (!$item->key instanceof String_ || $item->unpack || $item->byRef) {
                return null;
            }

            $items[$item->key->value] = $item->value;
        }

        return $items;
    }

    private function castToBool(Expr $value): Expr
    {
        if ($value instanceof String_ || $value instanceof Int_) {
            return new ConstFetch(new Name(filter_var($value->value, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false'));
        }

        return $value;
    }

    private function castToInt(Expr $value): Expr
    {
        if ($value instanceof String_ && is_numeric($value->value)) {
            return new Int_((int)$value->value);
        }

        return $value;
    }

    private function isEmptyArray(Expr $expr): bool
    {
        return $expr instanceof Array_ && $expr->items === [];
    }

    private function isValidArgumentName(string $name): bool
    {
        return preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name) === 1;
    }

    private function createArg(string $name, Expr $value): Arg
    {
        return new Arg($value, name: new Identifier($name));
    }
}

<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Rector;

use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\RuleDefinition;
use SourceBroker\T3api\Filter\OpenApiSupportingFilterInterface;
use SourceBroker\T3api\OperationHandler\OperationHandlerInterface;

/**
 * Makes `supports()` of operation handlers and `getOpenApiParameters()` of filters instance methods, as they are
 * since t3api 6.0.
 *
 * Not loaded by TYPO3, only by Rector.
 */
final class StaticExtensionMethodToInstanceRector extends AbstractRector
{
    /**
     * Interface => method which is not static since t3api 6.0
     */
    private const METHODS = [
        OperationHandlerInterface::class => 'supports',
        OpenApiSupportingFilterInterface::class => 'getOpenApiParameters',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Make supports() of t3api operation handlers and getOpenApiParameters() of filters instance methods',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        class MyHandler extends AbstractOperationHandler
                        {
                            public static function supports(OperationInterface $operation, Request $request): bool
                            {
                                return $operation->getKey() === 'get_current';
                            }
                        }
                        CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                        class MyHandler extends AbstractOperationHandler
                        {
                            public function supports(OperationInterface $operation, Request $request): bool
                            {
                                return $operation->getKey() === 'get_current';
                            }
                        }
                        CODE_SAMPLE
                ),
            ]
        );
    }

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    /**
     * @param Class_ $node
     */
    public function refactor(Node $node): ?Node
    {
        $hasChanged = false;
        foreach (self::METHODS as $interface => $methodName) {
            $classMethod = $node->getMethod($methodName);
            if (
                $classMethod === null
                || !$classMethod->isStatic()
                || !$this->isObjectType($node, new ObjectType($interface))
            ) {
                continue;
            }

            $classMethod->flags &= ~Modifiers::STATIC;
            $hasChanged = true;
        }

        return $hasChanged ? $node : null;
    }
}

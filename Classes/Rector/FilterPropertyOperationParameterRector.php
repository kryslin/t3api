<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeVisitor;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Rector\RuleDoc\CodeSample\CodeSample;
use Rector\RuleDoc\RuleDefinition;
use SourceBroker\T3api\Domain\Model\CollectionOperation;
use SourceBroker\T3api\Filter\FilterInterface;

/**
 * Adds the `CollectionOperation $operation` parameter of t3api 6.0 to `filterProperty()` of filters and passes it to
 * `parent::filterProperty()`.
 *
 * Not loaded by TYPO3, only by Rector.
 */
final class FilterPropertyOperationParameterRector extends AbstractRector
{
    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Add the operation parameter to filterProperty() of t3api filters',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        class MyFilter extends SearchFilter
                        {
                            public function filterProperty(string $property, $values, QueryInterface $query, ApiFilter $apiFilter): ?ConstraintInterface
                            {
                                return parent::filterProperty($property, $values, $query, $apiFilter);
                            }
                        }
                        CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                        class MyFilter extends SearchFilter
                        {
                            public function filterProperty(string $property, $values, QueryInterface $query, ApiFilter $apiFilter, CollectionOperation $operation): ?ConstraintInterface
                            {
                                return parent::filterProperty($property, $values, $query, $apiFilter, $operation);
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
        $classMethod = $node->getMethod('filterProperty');
        if (
            $classMethod === null
            || count($classMethod->params) !== 4
            || !$this->isObjectType($node, new ObjectType(FilterInterface::class))
        ) {
            return null;
        }

        $classMethod->params[] = new Param(
            new Variable('operation'),
            null,
            new FullyQualified(CollectionOperation::class)
        );

        $this->traverseNodesWithCallable((array)$classMethod->stmts, function (Node $node): int|Node|null {
            if ($node instanceof Class_) {
                return NodeVisitor::DONT_TRAVERSE_CURRENT_AND_CHILDREN;
            }

            if (
                $node instanceof StaticCall
                && $node->class instanceof Name
                && $node->class->toLowerString() === 'parent'
                && $node->name instanceof Identifier
                && $node->name->toLowerString() === 'filterproperty'
                && !$node->isFirstClassCallable()
                && count($node->getArgs()) === 4
            ) {
                $node->args[] = new Arg(new Variable('operation'));

                return $node;
            }

            return null;
        });

        return $node;
    }
}

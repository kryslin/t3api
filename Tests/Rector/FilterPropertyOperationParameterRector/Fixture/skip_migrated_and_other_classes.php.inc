<?php

namespace SourceBroker\T3api\Tests\Rector\FilterPropertyOperationParameterRector\Fixture;

use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Domain\Model\CollectionOperation;
use SourceBroker\T3api\Filter\AbstractFilter;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ConstraintInterface;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

class MigratedFilter extends AbstractFilter
{
    public function filterProperty(
        string $property,
        mixed $values,
        QueryInterface $query,
        ApiFilter $apiFilter,
        CollectionOperation $operation
    ): ?ConstraintInterface {
        return null;
    }
}

class NotFilter
{
    public function filterProperty(string $property, $values, QueryInterface $query, ApiFilter $apiFilter): void {}
}

?>

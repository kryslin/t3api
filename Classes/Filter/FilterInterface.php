<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Filter;

use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Domain\Model\CollectionOperation;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ConstraintInterface;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

interface FilterInterface
{
    public function filterProperty(
        string $property,
        mixed $values,
        QueryInterface $query,
        ApiFilter $apiFilter,
        CollectionOperation $operation,
    ): ?ConstraintInterface;
}

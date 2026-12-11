<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Filter;

use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Domain\Model\CollectionOperation;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ConstraintInterface;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

/**
 * Filters are fetched from the container (see FilterLocator), so they can use dependency injection.
 */
#[AutoconfigureTag(FilterInterface::TAG_NAME)]
interface FilterInterface
{
    public const TAG_NAME = 't3api.filter';

    public function filterProperty(
        string $property,
        mixed $values,
        QueryInterface $query,
        ApiFilter $apiFilter,
        CollectionOperation $operation,
    ): ?ConstraintInterface;
}

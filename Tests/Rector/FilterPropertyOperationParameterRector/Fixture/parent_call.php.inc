<?php

namespace SourceBroker\T3api\Tests\Rector\FilterPropertyOperationParameterRector\Fixture;

use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Filter\SearchFilter;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ConstraintInterface;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

class MySearchFilter extends SearchFilter
{
    public function filterProperty(
        string $property,
        $values,
        QueryInterface $query,
        ApiFilter $apiFilter
    ): ?ConstraintInterface {
        $values = array_filter((array)$values);

        return parent::filterProperty($property, $values, $query, $apiFilter);
    }
}

?>
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\FilterPropertyOperationParameterRector\Fixture;

use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Filter\SearchFilter;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ConstraintInterface;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

class MySearchFilter extends SearchFilter
{
    public function filterProperty(
        string $property,
        $values,
        QueryInterface $query,
        ApiFilter $apiFilter,
        \SourceBroker\T3api\Domain\Model\CollectionOperation $operation
    ): ?ConstraintInterface {
        $values = array_filter((array)$values);

        return parent::filterProperty($property, $values, $query, $apiFilter, $operation);
    }
}

?>

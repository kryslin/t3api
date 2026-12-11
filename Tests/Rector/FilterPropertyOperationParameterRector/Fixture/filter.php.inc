<?php

namespace SourceBroker\T3api\Tests\Rector\FilterPropertyOperationParameterRector\Fixture;

use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Filter\AbstractFilter;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ConstraintInterface;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

class MyFilter extends AbstractFilter
{
    public function filterProperty(string $property, $values, QueryInterface $query, ApiFilter $apiFilter): ?ConstraintInterface
    {
        return $query->equals($property, $values);
    }
}

?>
-----
<?php

namespace SourceBroker\T3api\Tests\Rector\FilterPropertyOperationParameterRector\Fixture;

use SourceBroker\T3api\Domain\Model\ApiFilter;
use SourceBroker\T3api\Filter\AbstractFilter;
use TYPO3\CMS\Extbase\Persistence\Generic\Qom\ConstraintInterface;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;

class MyFilter extends AbstractFilter
{
    public function filterProperty(string $property, $values, QueryInterface $query, ApiFilter $apiFilter, \SourceBroker\T3api\Domain\Model\CollectionOperation $operation): ?ConstraintInterface
    {
        return $query->equals($property, $values);
    }
}

?>

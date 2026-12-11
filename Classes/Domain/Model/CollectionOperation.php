<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Domain\Model;

use SourceBroker\T3api\Attribute\Operation\Operation;

class CollectionOperation extends AbstractOperation
{
    /**
     * @var ApiFilter[]
     */
    protected array $filters = [];

    protected Pagination $pagination;

    public function __construct(Operation $operation, ApiResource $apiResource)
    {
        parent::__construct($operation, $apiResource);
        $this->pagination = Pagination::create($operation->pagination, $apiResource->getPagination());
    }

    public function addFilter(ApiFilter $apiFilter): void
    {
        $this->filters[] = $apiFilter;
    }

    /**
     * @return ApiFilter[]
     */
    public function getFilters(): array
    {
        return $this->filters;
    }

    public function getPagination(): Pagination
    {
        return $this->pagination;
    }
}

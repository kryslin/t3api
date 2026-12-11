<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Domain\Model;

use SourceBroker\T3api\Attribute\Settings\Pagination as PaginationSettings;
use SourceBroker\T3api\Exception\InvalidPaginationParameterException;
use Symfony\Component\HttpFoundation\Request;
use TYPO3\CMS\Core\Http\ServerRequest as Typo3Request;

class Pagination
{
    protected bool $serverEnabled = true;

    protected bool $clientEnabled = false;

    protected ?int $itemsPerPage = 30;

    protected int $maximumItemsPerPage = 9999999;

    protected bool $clientItemsPerPage = false;

    protected string $itemsPerPageParameterName = 'itemsPerPage';

    protected string $enabledParameterName = 'pagination';

    protected string $pageParameterName = 'page';

    protected array $parameters = [];

    public static function create(?PaginationSettings $settings = null, ?self $base = null): self
    {
        $pagination = $base !== null ? clone $base : new self();

        $pagination->serverEnabled = $settings?->enabled ?? $pagination->serverEnabled;
        $pagination->clientEnabled = $settings?->clientEnabled ?? $pagination->clientEnabled;
        $pagination->itemsPerPage = $settings?->itemsPerPage ?? $pagination->itemsPerPage;
        $pagination->maximumItemsPerPage = $settings?->maximumItemsPerPage ?? $pagination->maximumItemsPerPage;
        $pagination->clientItemsPerPage = $settings?->clientItemsPerPage ?? $pagination->clientItemsPerPage;
        $pagination->enabledParameterName = $settings?->enabledParameterName ?? $pagination->enabledParameterName;
        $pagination->itemsPerPageParameterName = $settings?->itemsPerPageParameterName
            ?? $pagination->itemsPerPageParameterName;
        $pagination->pageParameterName = $settings?->pageParameterName ?? $pagination->pageParameterName;

        return $pagination;
    }

    public function setParametersFromRequest(Request|Typo3Request $request): self
    {
        if ($request instanceof Request) {
            parse_str($request->getQueryString() ?? '', $this->parameters);
        } else {
            $this->parameters = $request->getQueryParams();
        }

        return $this;
    }

    public function isEnabled(): bool
    {
        return $this->clientEnabled && isset($this->parameters[$this->enabledParameterName])
            ? (bool)$this->parameters[$this->enabledParameterName]
            : $this->isServerEnabled();
    }

    /**
     * Validates client parameters the same way API Platform does: page has to be an integer >= 1,
     * items per page an integer >= 0 (0 returns no members, only the number of all items).
     *
     * @throws InvalidPaginationParameterException
     */
    public function validate(): void
    {
        $this->getPage();

        if ($this->getClientNumberOfItemsPerPage() === 0 && $this->getPage() > 1) {
            throw InvalidPaginationParameterException::pageWithZeroItemsPerPage(
                $this->pageParameterName,
                $this->itemsPerPageParameterName
            );
        }
    }

    public function getNumberOfItemsPerPage(): int
    {
        if ($this->getClientNumberOfItemsPerPage() === 0) {
            return 0;
        }

        return min(array_filter(
            [$this->maximumItemsPerPage, $this->getClientNumberOfItemsPerPage() ?? $this->itemsPerPage],
            static function (?int $itemsPerPage): bool {
                return $itemsPerPage !== null && $itemsPerPage !== 0;
            }
        ));
    }

    /**
     * @throws InvalidPaginationParameterException
     */
    public function getPage(): int
    {
        if (!isset($this->parameters[$this->pageParameterName])) {
            return 1;
        }

        $page = filter_var($this->parameters[$this->pageParameterName], FILTER_VALIDATE_INT);

        if ($page === false || $page < 1) {
            throw InvalidPaginationParameterException::invalidPage($this->pageParameterName);
        }

        return $page;
    }

    public function getOffset(): int
    {
        return ($this->getPage() - 1) * $this->getNumberOfItemsPerPage();
    }

    public function getPageParameterName(): string
    {
        return $this->pageParameterName;
    }

    public function isClientItemsPerPage(): bool
    {
        return $this->clientItemsPerPage;
    }

    public function getItemsPerPageParameterName(): string
    {
        return $this->itemsPerPageParameterName;
    }

    public function getMaximumItemsPerPage(): int
    {
        return $this->maximumItemsPerPage;
    }

    public function getEnabledParameterName(): string
    {
        return $this->enabledParameterName;
    }

    public function isServerEnabled(): bool
    {
        return $this->serverEnabled;
    }

    public function isClientEnabled(): bool
    {
        return $this->clientEnabled;
    }

    /**
     * @throws InvalidPaginationParameterException
     */
    protected function getClientNumberOfItemsPerPage(): ?int
    {
        if ($this->clientItemsPerPage && isset($this->parameters[$this->itemsPerPageParameterName])) {
            $itemsPerPage = filter_var($this->parameters[$this->itemsPerPageParameterName], FILTER_VALIDATE_INT);

            if ($itemsPerPage === false || $itemsPerPage < 0) {
                throw InvalidPaginationParameterException::invalidItemsPerPage($this->itemsPerPageParameterName);
            }

            return $itemsPerPage;
        }

        return null;
    }
}

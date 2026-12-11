<?php

declare(strict_types=1);

namespace T3apiTests\FunctionalTest\Domain\Model;

use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Attribute\Operation\GetCollection;
use SourceBroker\T3api\Attribute\Settings\ResponseCache;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

#[ApiResource(
    operations: [
        new GetCollection(
            path: '/books',
            security: '1 == 1',
            cache: new ResponseCache(
                tags: ['functional_custom_tag'],
                memberTagExpressions: ["'author_' ~ object.getAuthor().getUid()"],
            ),
        ),
        new Get(path: '/books/{id}'),
    ],
    cache: new ResponseCache(
        lifetime: 3600,
        readCondition: "request.query.get('nocache') == null",
        writeCondition: "request.query.get('nocache') == null",
    ),
)]
class Book extends AbstractEntity
{
    protected string $title = '';

    protected ?Author $author = null;

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getAuthor(): ?Author
    {
        return $this->author;
    }
}

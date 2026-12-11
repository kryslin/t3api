<?php

declare(strict_types=1);

namespace T3apiTests\FunctionalTest\Domain\Model;

use SourceBroker\T3api\Attribute\ApiResource;
use SourceBroker\T3api\Attribute as T3api;
use SourceBroker\T3api\Attribute\Operation\Get;
use SourceBroker\T3api\Attribute\Operation\GetCollection;
use SourceBroker\T3api\Attribute\Operation\Post;
use SourceBroker\T3api\Attribute\Serializer\VirtualProperty;
use SourceBroker\T3api\Attribute\Settings\Upload;

#[ApiResource(
    operations: [
        new GetCollection(path: '/files', normalizationContext: ['fileTokens' => true]),
        new Post(path: '/files'),
        new Get(path: '/files/{id}'),
    ],
    upload: new Upload(
        folder: '1:/user_upload/t3api-test/',
        allowedFileExtensions: ['png'],
        conflictMode: 'rename',
    ),
)]
class File extends \TYPO3\CMS\Extbase\Domain\Model\File
{
    #[VirtualProperty('url')]
    public function getUrl(): ?string
    {
        return $this->getOriginalResource()->getPublicUrl();
    }

    #[T3api\Serializer\VirtualProperty('name')]
    public function getName(): string
    {
        return $this->getOriginalResource()->getName();
    }
}

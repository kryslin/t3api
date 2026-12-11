<?php
namespace SourceBroker\T3apinews\Domain\Model;

use SourceBroker\T3api\Attribute as T3api;

#[T3api\ApiResource(
    operations: [
        new T3api\Operation\Post(path: '/news/files'),
    ],
    upload: new T3api\Settings\Upload(
        folder: '1:/user_upload/media-export-excluded/',
        allowedFileExtensions: ['jpg', 'jpeg', 'png'],
        conflictMode: 'rename',
    ),
)]
class File extends \TYPO3\CMS\Extbase\Domain\Model\File
{
}

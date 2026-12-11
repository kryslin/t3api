<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php80\Rector\Class_\AnnotationToAttributeRector;
use Rector\Php80\ValueObject\AnnotationToAttribute;
use Rector\Renaming\Rector\Name\RenameClassRector;
use SourceBroker\T3api\Rector\ApiResourceArrayToObjectsRector;

// Migration of annotations of t3api 5.x as in the documentation (GettingStarted), limited to `ApiResource`
return RectorConfig::configure()
    ->withImportNames(importShortClasses: false, removeUnusedImports: true)
    ->withConfiguredRule(AnnotationToAttributeRector::class, [
        new AnnotationToAttribute('SourceBroker\T3api\Annotation\ApiResource', 'SourceBroker\T3api\Attribute\ApiResource'),
    ])
    ->withConfiguredRule(RenameClassRector::class, [
        'SourceBroker\T3api\Annotation\ApiResource' => 'SourceBroker\T3api\Attribute\ApiResource',
    ])
    ->withRules([ApiResourceArrayToObjectsRector::class]);

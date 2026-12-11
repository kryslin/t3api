<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use SourceBroker\T3api\Rector\ApiResourceArrayToObjectsRector;

return RectorConfig::configure()
    ->withRules([ApiResourceArrayToObjectsRector::class]);

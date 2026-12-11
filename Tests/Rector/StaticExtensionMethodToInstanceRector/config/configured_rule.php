<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use SourceBroker\T3api\Rector\StaticExtensionMethodToInstanceRector;

return RectorConfig::configure()
    ->withRules([StaticExtensionMethodToInstanceRector::class]);

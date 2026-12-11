<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use SourceBroker\T3api\Rector\FilterPropertyOperationParameterRector;

return RectorConfig::configure()
    ->withRules([FilterPropertyOperationParameterRector::class]);

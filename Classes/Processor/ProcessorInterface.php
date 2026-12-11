<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Processor;

use Psr\Http\Message\ResponseInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\Request;

/**
 * Processors are called by priority (#[AsTaggedItem(priority: ...)]).
 */
#[AutoconfigureTag(ProcessorInterface::TAG_NAME)]
interface ProcessorInterface
{
    public const TAG_NAME = 't3api.processor';

    public function process(Request $request, ResponseInterface &$response): void;
}

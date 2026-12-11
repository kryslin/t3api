<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Provider\ApiResourcePath;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(ApiResourcePathProvider::TAG_NAME)]
interface ApiResourcePathProvider
{
    public const TAG_NAME = 't3api.api_resource_path_provider';

    /**
     * Returns iterable collection of absolute paths (strings) to the files
     * with potential API resource classes
     * @return iterable<string>
     */
    public function getAll(): iterable;
}

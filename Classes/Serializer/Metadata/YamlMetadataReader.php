<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

use SourceBroker\T3api\Utility\ConfigurationFileUtility;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads serializer metadata from YAML files of directories registered in `serializerMetadataDirs` and of
 * `Configuration/T3api/Serialization/` of loaded extensions. Metadata of a class from all files is merged and
 * overrides metadata of attributes.
 */
#[AsTaggedItem(priority: 200)]
class YamlMetadataReader implements MetadataReaderInterface
{
    public const DIRECTORY = 'Configuration/T3api/Serialization/';

    /**
     * @var array<string, mixed[]>|null
     */
    protected ?array $metadata = null;

    /**
     * @var array<string, string[]>
     */
    protected array $filesByClass = [];

    /**
     * @var string[]
     */
    protected array $directories = [];

    public function read(\ReflectionClass $class): array
    {
        return $this->getMetadata()[$class->getName()] ?? [];
    }

    /**
     * @return string[] Classes with metadata in YAML files
     */
    public function getClassNames(): array
    {
        return array_keys($this->getMetadata());
    }

    /**
     * Files defining metadata of the class and all directories of metadata files, as adding a file changes
     * modification time of its directory.
     *
     * @return string[]
     */
    public function getResources(\ReflectionClass $class): array
    {
        $this->getMetadata();

        return array_merge($this->filesByClass[$class->getName()] ?? [], $this->directories);
    }

    /**
     * @return array<string, mixed[]>
     */
    protected function getMetadata(): array
    {
        if ($this->metadata === null) {
            $metadataOfFiles = [];
            foreach ($this->getMetadataFiles() as $file) {
                $fileMetadata = Yaml::parseFile($file) ?? [];
                $metadataOfFiles[] = $fileMetadata;
                foreach (array_keys($fileMetadata) as $class) {
                    $this->filesByClass[$class][] = $file;
                }
                $this->directories[] = dirname($file);
            }
            $this->metadata = array_replace_recursive([], ...$metadataOfFiles);
            $this->directories = array_values(array_unique($this->directories));
        }

        return $this->metadata;
    }

    /**
     * Files of registered directories first, then files of `Configuration/T3api/Serialization/` of loaded extensions,
     * which are not loaded again when their directory is registered too.
     *
     * @return string[]
     */
    protected function getMetadataFiles(): array
    {
        $files = [];
        $registeredDirectories = [];
        foreach ($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['serializerMetadataDirs'] as $serializerMetadataDir) {
            $files[] = glob(rtrim($serializerMetadataDir, '/') . '/*.yml') ?: [];
            $registeredDirectories[] = realpath($serializerMetadataDir);
            if (is_dir($serializerMetadataDir)) {
                $this->directories[] = rtrim($serializerMetadataDir, '/');
            }
        }

        $files[] = array_values(array_filter(
            ConfigurationFileUtility::getYamlFilesOfLoadedExtensions(self::DIRECTORY),
            static fn(string $file): bool => !in_array(realpath(dirname($file)), $registeredDirectories, true)
        ));

        return array_merge(...$files);
    }
}

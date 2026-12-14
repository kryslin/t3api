<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Serializer\Metadata;

/**
 * Stream wrapper serving YAML metadata from memory, so `YamlDriver` of JMS serializer reads metadata built by
 * `T3apiDriver` without a file written to disk.
 *
 * @internal
 */
final class YamlMetadataStream
{
    public const PROTOCOL = 't3api-metadata';

    /**
     * @var array<string, string>
     */
    private static array $contents = [];

    /**
     * @var resource|null
     */
    public $context;

    private string $content = '';

    private int $position = 0;

    public static function getPath(string $class): string
    {
        return self::PROTOCOL . '://' . str_replace('\\', '.', $class) . '.yml';
    }

    public static function add(string $class, string $content): string
    {
        if (!in_array(self::PROTOCOL, stream_get_wrappers(), true)) {
            stream_wrapper_register(self::PROTOCOL, self::class);
        }

        $path = self::getPath($class);
        self::$contents[$path] = $content;

        return $path;
    }

    public static function remove(string $path): void
    {
        unset(self::$contents[$path]);
    }

    public static function has(string $path): bool
    {
        return isset(self::$contents[$path]);
    }

    public function stream_open(string $path, string $mode): bool
    {
        if (!isset(self::$contents[$path]) || !in_array($mode, ['r', 'rb'], true)) {
            return false;
        }

        $this->content = self::$contents[$path];
        $this->position = 0;

        return true;
    }

    public function stream_read(int $count): string
    {
        $chunk = substr($this->content, $this->position, $count);
        $this->position += strlen($chunk);

        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->position >= strlen($this->content);
    }

    /**
     * @return array<string, int>
     */
    public function stream_stat(): array
    {
        return self::stat($this->content);
    }

    /**
     * @return array<string, int>|false
     */
    public function url_stat(string $path, int $flags): array|false
    {
        return isset(self::$contents[$path]) ? self::stat(self::$contents[$path]) : false;
    }

    /**
     * @return array<string, int>
     */
    private static function stat(string $content): array
    {
        // Regular file readable by everyone
        return ['mode' => 0100444, 'size' => strlen($content)];
    }
}

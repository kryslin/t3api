<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Serializer\Metadata;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Serializer\Metadata\YamlMetadataStream;
use Symfony\Component\Yaml\Yaml;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class YamlMetadataStreamTest extends UnitTestCase
{
    #[Test]
    public function addedContentIsReadableLikeFile(): void
    {
        $path = YamlMetadataStream::add('Vendor\\Ext\\Foo', "Vendor\\Ext\\Foo:\n  properties: {  }\n");

        try {
            self::assertSame('t3api-metadata://Vendor.Ext.Foo.yml', $path);
            self::assertTrue(YamlMetadataStream::has($path));
            self::assertTrue(is_file($path));
            self::assertTrue(is_readable($path));
            self::assertSame("Vendor\\Ext\\Foo:\n  properties: {  }\n", file_get_contents($path));
            self::assertSame(['Vendor\\Ext\\Foo' => ['properties' => []]], Yaml::parseFile($path));
        } finally {
            YamlMetadataStream::remove($path);
        }
    }

    #[Test]
    public function removedContentIsNotAvailable(): void
    {
        $path = YamlMetadataStream::add('Vendor\\Ext\\Foo', 'content');
        YamlMetadataStream::remove($path);

        self::assertFalse(YamlMetadataStream::has($path));
        self::assertFalse(is_file($path));
        self::assertFalse(@file_get_contents($path));
    }

    #[Test]
    public function contentCanNotBeWritten(): void
    {
        $path = YamlMetadataStream::add('Vendor\\Ext\\Foo', 'content');

        try {
            self::assertFalse(@fopen($path, 'w'));
            self::assertSame('content', file_get_contents($path));
        } finally {
            YamlMetadataStream::remove($path);
        }
    }

    #[Test]
    public function longContentIsReadCompletely(): void
    {
        $content = str_repeat("line of metadata\n", 2000);
        $path = YamlMetadataStream::add('Vendor\\Ext\\Foo', $content);

        try {
            self::assertSame($content, file_get_contents($path));
        } finally {
            YamlMetadataStream::remove($path);
        }
    }
}

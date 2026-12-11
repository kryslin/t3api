<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Serializer\Handler;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Serializer\Handler\HandlerParams;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class HandlerParamsTest extends UnitTestCase
{
    public static function encodeReturnsCorrectValueDataProvider(): array
    {
        return [
            'no params' => [[], ''],
            'strings' => [['800c', ''], '\'800c\',\'\''],
            'numbers' => [[450, 1.5], '\'450\',\'1.5\''],
            'null' => [[null], '\'\''],
            'array' => [[['a' => 'b', 'c' => [1, 2]]], '\'{"a":"b","c":[1,2]}\''],
            'array with special characters' => [[['x' => '\'"<&']], '\'{"x":"\u0027\u0022\u003C\u0026"}\''],
        ];
    }

    #[DataProvider('encodeReturnsCorrectValueDataProvider')]
    #[Test]
    public function encodeReturnsCorrectValue(array $params, string $expected): void
    {
        self::assertSame($expected, HandlerParams::encode($params));
    }

    #[Test]
    public function encodeThrowsExceptionForObject(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1600582783504);

        HandlerParams::encode([new \stdClass()]);
    }

    #[Test]
    public function encodeThrowsExceptionForArrayNotEncodableToJson(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1600582676444);

        HandlerParams::encode([[NAN]]);
    }

    public static function decodeReturnsCorrectValueDataProvider(): array
    {
        return [
            'string' => ['800c', '800c'],
            'empty string' => ['', ''],
            'number' => ['600', 600],
            'array' => ['{"a":"b","c":[1,2]}', ['a' => 'b', 'c' => [1, 2]]],
        ];
    }

    #[DataProvider('decodeReturnsCorrectValueDataProvider')]
    #[Test]
    public function decodeReturnsCorrectValue(string $value, mixed $expected): void
    {
        self::assertSame($expected, HandlerParams::decode($value));
    }

    #[Test]
    public function decodeInvertsEncodedArray(): void
    {
        $param = ['x' => '\'"<&', 'list' => [1, 'two', null]];
        $encoded = HandlerParams::encode([$param]);

        self::assertSame($param, HandlerParams::decode(substr($encoded, 1, -1)));
    }
}

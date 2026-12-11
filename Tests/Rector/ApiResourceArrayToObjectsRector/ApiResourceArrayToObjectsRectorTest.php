<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

class ApiResourceArrayToObjectsRectorTest extends AbstractRectorTestCase
{
    #[Test]
    #[DataProvider('provideData')]
    public function migratesArrayConfiguration(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): \Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__ . '/Fixture');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__ . '/config/configured_rule.php';
    }
}

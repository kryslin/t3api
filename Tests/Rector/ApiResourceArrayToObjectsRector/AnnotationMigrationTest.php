<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Rector\ApiResourceArrayToObjectsRector;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

class AnnotationMigrationTest extends AbstractRectorTestCase
{
    #[Test]
    #[DataProvider('provideData')]
    public function migratesAnnotationsInOneRun(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): \Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__ . '/FixtureAnnotationMigration');
    }

    public function provideConfigFilePath(): string
    {
        return __DIR__ . '/config/annotation_migration.php';
    }
}

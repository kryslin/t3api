<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Unit\Dispatcher;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Dispatcher\AbstractDispatcher;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class AbstractDispatcherTest extends UnitTestCase
{
    private const LIST_KEYS = [
        'operationHandlers',
        'processors',
        'apiResourcePathProviders',
        'serializerHandlers',
        'serializerSubscribers',
        'serializerObjectConstructors',
    ];

    private array $originalExtconf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalExtconf = $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api'] ?? [];
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api'] = ['basePath' => '_api'];
    }

    protected function tearDown(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api'] = $this->originalExtconf;
        parent::tearDown();
    }

    public static function classListLeftInExtconfDataProvider(): \Generator
    {
        foreach (self::LIST_KEYS as $listKey) {
            yield $listKey . ' with priorities' => [$listKey, ['Vendor\\Ext\\MyClass' => 50]];
            yield $listKey . ' without priorities' => [$listKey, ['Vendor\\Ext\\MyClass']];
        }
    }

    #[DataProvider('classListLeftInExtconfDataProvider')]
    #[Test]
    public function classListLeftInExtconfThrowsException(string $listKey, array $classes): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api'][$listKey] = $classes;

        $this->expectException(\LogicException::class);
        $this->expectExceptionCode(1797026851001);
        $this->expectExceptionMessage(
            '`$GLOBALS[\'TYPO3_CONF_VARS\'][\'EXTCONF\'][\'t3api\'][\'' . $listKey . '\']` is not supported since t3api 6.0, '
            . 'register `Vendor\\Ext\\MyClass` as tagged services instead'
        );

        $this->assertNoExtensionListsInExtconf();
    }

    #[Test]
    public function missingOrEmptyClassListsAreAccepted(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['t3api']['processors'] = [];

        $this->assertNoExtensionListsInExtconf();

        $this->addToAssertionCount(1);
    }

    private function assertNoExtensionListsInExtconf(): void
    {
        (new \ReflectionMethod(AbstractDispatcher::class, 'assertNoExtensionListsInExtconf'))->invoke(null);
    }
}

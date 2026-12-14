<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Service\SerializerService;
use T3apiTests\FunctionalTest\Domain\Model\Product;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class SerializerServiceTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/t3api',
        'typo3conf/ext/t3api/Tests/Functional/Fixtures/Extensions/t3api_functional_test',
    ];

    #[Test]
    public function metadataIsCachedWithoutGeneratedFiles(): void
    {
        $serializerService = $this->get(SerializerService::class);
        $product = $serializerService->deserialize('{"tags":[]}', Product::class);

        self::assertInstanceOf(Product::class, $product);
        self::assertSame(
            ['title' => '', 'tags' => []],
            array_intersect_key(json_decode($serializerService->serialize($product), true), ['title' => 0, 'tags' => 0])
        );
        self::assertDirectoryDoesNotExist(Environment::getVarPath() . '/cache/code/t3api/jms-metadir');
        self::assertNotEmpty(glob(SerializerService::getSerializerCacheDirectory() . '/metadata-3/*.php'));
    }

    #[Test]
    public function metadataGeneratedByPreviousVersionIsRemovedWithCaches(): void
    {
        $directory = Environment::getVarPath() . '/cache/code/t3api/jms-metadir';
        GeneralUtility::mkdir_deep($directory);
        file_put_contents($directory . '/Vendor.Foo.yml', 'Vendor\\Foo: {}');

        SerializerService::clearCache(['cacheCmd' => 'all']);

        self::assertDirectoryDoesNotExist($directory);
    }
}

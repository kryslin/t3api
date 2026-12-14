<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Tests\Functional\Command;

use PHPUnit\Framework\Attributes\Test;
use SourceBroker\T3api\Response\HydraCollectionResponse;
use SourceBroker\T3api\Serializer\Metadata\AttributeMetadataReader;
use SourceBroker\T3api\Serializer\Metadata\YamlMetadataReader;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Yaml\Yaml;
use T3apiTests\FunctionalTest\Domain\Model\Article;
use T3apiTests\FunctionalTest\Domain\Model\Product;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\CMS\Extbase\DomainObject\AbstractDomainObject;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

class SerializerMetadataCommandTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3conf/ext/t3api',
        'typo3conf/ext/t3api/Tests/Functional/Fixtures/Extensions/t3api_functional_test',
    ];

    #[Test]
    public function mergedMetadataOfClassAndParentsIsShown(): void
    {
        $commandTester = $this->execute(['class' => Article::class]);
        $metadata = Yaml::parse($commandTester->getDisplay());

        self::assertSame(Command::SUCCESS, $commandTester->getStatusCode());
        self::assertSame([AbstractDomainObject::class, AbstractEntity::class, Article::class], array_keys($metadata));
        // Groups from YAML of the fixture extension, type from PropertyInfo
        self::assertEquals(['groups' => ['api_article'], 'type' => 'string'], $metadata[Article::class]['properties']['title']);
    }

    #[Test]
    public function outputWithoutColorsIsDumpedYaml(): void
    {
        $display = $this->execute(['class' => Article::class])->getDisplay();

        self::assertSame(Yaml::dump(Yaml::parse($display), 99), $display);
        self::assertStringNotContainsString("\033[", $display);
    }

    #[Test]
    public function coloredOutputContainsSameYaml(): void
    {
        $plain = $this->execute(['class' => Article::class, '--resources' => true])->getDisplay();
        $commandTester = new CommandTester($this->get(CommandRegistry::class)->get('t3api:serializer:metadata'));
        $commandTester->execute(['class' => Article::class, '--resources' => true], ['decorated' => true]);
        $colored = $commandTester->getDisplay();

        self::assertStringContainsString("\033[", $colored);
        self::assertSame($plain, preg_replace('/\033\[[0-9;]*m/', '', $colored));
    }

    #[Test]
    public function metadataOfEveryReaderIsShown(): void
    {
        $display = $this->execute(['class' => Article::class, '--readers' => true])->getDisplay();

        self::assertStringContainsString('# ' . YamlMetadataReader::class, $display);
        self::assertStringContainsString('# ' . AttributeMetadataReader::class, $display);
        self::assertLessThan(
            strpos($display, '# ' . AttributeMetadataReader::class),
            strpos($display, '# ' . YamlMetadataReader::class)
        );
    }

    #[Test]
    public function resourcesAreShown(): void
    {
        $display = $this->execute(['class' => Article::class, '--resources' => true])->getDisplay();

        self::assertStringContainsString(
            '# Resource: ' . (new \ReflectionClass(Article::class))->getFileName(),
            $display
        );
        self::assertStringContainsString('Configuration/T3api/Serialization/Article.yaml', $display);
    }

    #[Test]
    public function classIsChosenFromDomainModelsAndClassesOfYamlMetadata(): void
    {
        $commandTester = new CommandTester($this->get(CommandRegistry::class)->get('t3api:serializer:metadata'));
        $commandTester->setInputs([Product::class]);
        $commandTester->execute([]);
        $display = $commandTester->getDisplay();

        self::assertSame(Command::SUCCESS, $commandTester->getStatusCode());
        // Domain model of the fixture extension and class of YAML metadata of t3api
        self::assertStringContainsString(Article::class, $display);
        self::assertStringContainsString(HydraCollectionResponse::class, $display);
        self::assertStringContainsString(Product::class . ':', $display);
    }

    #[Test]
    public function classIsRequiredInNonInteractiveMode(): void
    {
        $commandTester = new CommandTester($this->get(CommandRegistry::class)->get('t3api:serializer:metadata'));
        $commandTester->execute([], ['interactive' => false]);

        self::assertSame(Command::FAILURE, $commandTester->getStatusCode());
        self::assertStringContainsString('Class is required in non-interactive mode', $commandTester->getDisplay());
    }

    #[Test]
    public function notExistingClassIsRejected(): void
    {
        $commandTester = $this->execute(['class' => 'Vendor\\NotExisting']);

        self::assertSame(Command::FAILURE, $commandTester->getStatusCode());
        self::assertStringContainsString('Class `Vendor\\NotExisting` does not exist', $commandTester->getDisplay());
    }

    private function execute(array $input): CommandTester
    {
        $commandTester = new CommandTester($this->get(CommandRegistry::class)->get('t3api:serializer:metadata'));
        $commandTester->execute($input);

        return $commandTester;
    }
}

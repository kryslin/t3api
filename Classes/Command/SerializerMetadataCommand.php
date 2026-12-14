<?php

declare(strict_types=1);

namespace SourceBroker\T3api\Command;

use SourceBroker\T3api\Domain\Repository\ApiResourceRepository;
use SourceBroker\T3api\Serializer\Metadata\MetadataReaderCollection;
use SourceBroker\T3api\Serializer\Metadata\MetadataReaderInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Yaml\Yaml;

#[AsCommand(
    name: 't3api:serializer:metadata',
    description: 'Shows serializer metadata of a class and its parents in the format of JMS serializer YAML metadata, as built from attributes, YAML files and other metadata readers.'
)]
class SerializerMetadataCommand extends Command
{
    public function __construct(
        protected readonly MetadataReaderCollection $metadataReaderCollection,
        protected readonly ApiResourceRepository $apiResourceRepository
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                'class',
                InputArgument::OPTIONAL,
                'Fully qualified class name, chosen from domain models and classes of YAML metadata when omitted'
            )
            ->addOption(
                'readers',
                null,
                InputOption::VALUE_NONE,
                'Show metadata of every metadata reader (the highest priority first) instead of merged metadata'
            )
            ->addOption(
                'resources',
                null,
                InputOption::VALUE_NONE,
                'Show files and directories the metadata depends on (metadata is built again in debug mode when they change)'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $class = ltrim((string)$input->getArgument('class'), '\\');
        if ($class === '') {
            if (!$input->isInteractive()) {
                $output->writeln('<error>Class is required in non-interactive mode</error>');

                return Command::FAILURE;
            }
            $class = (new SymfonyStyle($input, $output))->choice('Class', $this->getSelectableClasses());
        }
        if (!class_exists($class) && !interface_exists($class)) {
            $output->writeln(sprintf('<error>Class `%s` does not exist</error>', $class));

            return Command::FAILURE;
        }

        // Parents first - JMS serializer builds metadata of every class of the hierarchy and merges it in this order
        foreach (array_reverse($this->getClassHierarchy(new \ReflectionClass($class))) as $reflectionClass) {
            if ($input->getOption('readers')) {
                /** @var MetadataReaderInterface $reader */
                foreach ($this->metadataReaderCollection->readByReader($reflectionClass) as $reader => $metadata) {
                    $output->writeln(sprintf('<comment># %s</comment>', OutputFormatter::escape($reader::class)));
                    $output->write($this->highlight(Yaml::dump([$reflectionClass->getName() => $metadata], 99)));
                }
            } else {
                $output->write($this->highlight(Yaml::dump(
                    [$reflectionClass->getName() => $this->metadataReaderCollection->read($reflectionClass)],
                    99
                )));
            }

            if ($input->getOption('resources')) {
                foreach ($this->metadataReaderCollection->getResources($reflectionClass) as $resource) {
                    $output->writeln(sprintf('<comment># Resource: %s</comment>', OutputFormatter::escape($resource)));
                }
            }
        }

        return Command::SUCCESS;
    }

    /**
     * Colors keys and values of YAML dumped by Symfony YAML. Without a decorated output (e.g. redirected to a file)
     * the styles are removed, so the output is the dumped YAML.
     */
    protected function highlight(string $yaml): string
    {
        $lines = [];
        foreach (explode("\n", rtrim($yaml, "\n")) as $line) {
            $lines[] = $this->highlightLine($line);
        }

        return implode("\n", $lines) . "\n";
    }

    protected function highlightLine(string $line): string
    {
        if (preg_match('/^(\s*)- (.*)$/', $line, $matches) === 1) {
            return $matches[1] . '- ' . $this->highlightValue($matches[2]);
        }

        // Key (quoted or plain, plain keys of the dumped metadata never contain `:`) and optional inline value
        if (preg_match('/^(\s*)(\'(?:[^\']|\'\')*\'|"(?:[^"\\\\]|\\\\.)*"|[^\'"\s][^:]*):(?: (.*))?$/', $line, $matches) === 1) {
            $key = sprintf($matches[1] === '' ? '<options=bold>%s</>' : '<fg=cyan>%s</>', OutputFormatter::escape($matches[2]));

            return $matches[1] . $key . ':' . (isset($matches[3]) ? ' ' . $this->highlightValue($matches[3]) : '');
        }

        return OutputFormatter::escape($line);
    }

    protected function highlightValue(string $value): string
    {
        if (in_array($value, ['{  }', '[]'], true)) {
            return $value;
        }

        if (preg_match('/^(-?\d+(\.\d+)?|true|false|null|~)$/', $value) === 1) {
            return sprintf('<fg=yellow>%s</>', $value);
        }

        return sprintf('<fg=green>%s</>', OutputFormatter::escape($value));
    }

    /**
     * @return class-string[] Domain models (possible API resources) and classes of YAML metadata
     */
    protected function getSelectableClasses(): array
    {
        $classes = array_filter(
            array_unique([
                ...$this->apiResourceRepository->getDomainModelClassNames(),
                ...$this->metadataReaderCollection->getYamlClassNames(),
            ]),
            static fn(string $class): bool => class_exists($class) || interface_exists($class)
        );
        sort($classes);

        return $classes;
    }

    /**
     * @return \ReflectionClass[]
     */
    protected function getClassHierarchy(\ReflectionClass $class): array
    {
        $classes = [];
        for ($reflectionClass = $class; $reflectionClass !== false; $reflectionClass = $reflectionClass->getParentClass()) {
            $classes[] = $reflectionClass;
        }

        return $classes;
    }
}

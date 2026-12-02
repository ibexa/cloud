<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Cloud\Command;

use Ibexa\Cloud\Command\IbexaSetupCommand;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

#[CoversClass(IbexaSetupCommand::class)]
final class IbexaSetupCommandTest extends TestCase
{
    private const string RESOURCES_PATH = __DIR__ . '/../../../resources/upsun';

    private string $projectDir;

    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->projectDir = $this->filesystem->tempnam(sys_get_temp_dir(), 'ibexa_cloud_setup_');
        $this->filesystem->remove($this->projectDir);
        $this->filesystem->mkdir($this->projectDir);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->projectDir);
    }

    public function testDoesNothingWithoutCloudProvider(): void
    {
        $output = new BufferedOutput();

        $result = (new IbexaSetupCommand($this->projectDir))($this->createIo($output));

        self::assertSame(Command::SUCCESS, $result);
        self::assertStringContainsString('No cloud provider was chosen.', $output->fetch());
        self::assertSame([], $this->getRelativeFilePaths($this->projectDir));
    }

    public function testCopiesUpsunFiles(): void
    {
        $result = (new IbexaSetupCommand($this->projectDir))($this->createIo(new BufferedOutput()), upsun: true);

        self::assertSame(Command::SUCCESS, $result);

        foreach ([
            '.nvmrc',
            '.platform.app.yaml',
            '.platform/routes.yaml',
            '.platform/services.yaml',
            '.platform/varnish.vcl',
            '.platform/varnish9.vcl',
            '.platform/configsets/solr6/conf/schema.xml',
            'bin/platformsh_prestart_cacheclear.sh',
            'config/packages/http.yaml',
        ] as $expectedFile) {
            self::assertFileExists($this->projectDir . '/' . $expectedFile);
        }

        self::assertSame(
            $this->getRelativeFilePaths(self::RESOURCES_PATH),
            $this->getRelativeFilePaths($this->projectDir),
        );
    }

    public function testOverwritesExistingFiles(): void
    {
        $this->filesystem->dumpFile($this->projectDir . '/.platform.app.yaml', 'outdated');
        $output = new BufferedOutput();

        (new IbexaSetupCommand($this->projectDir))($this->createIo($output), upsun: true);

        self::assertFileEquals(
            self::RESOURCES_PATH . '/.platform.app.yaml',
            $this->projectDir . '/.platform.app.yaml',
        );
        self::assertStringContainsString(
            "File '.platform.app.yaml' exists and has been overwritten",
            $output->fetch(),
        );
    }

    private function createIo(BufferedOutput $output): SymfonyStyle
    {
        return new SymfonyStyle(new ArrayInput([]), $output);
    }

    /**
     * @return list<string>
     */
    private function getRelativeFilePaths(string $directory): array
    {
        $finder = (new Finder())
            ->in($directory)
            ->ignoreDotFiles(false)
            ->followLinks()
            ->files();

        $paths = [];
        foreach ($finder as $file) {
            $paths[] = $file->getRelativePathname();
        }
        sort($paths);

        return $paths;
    }
}

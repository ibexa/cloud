<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Cloud\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

#[AsCommand(name: 'ibexa:cloud:setup', description: 'Runs post install configuration tool.')]
final readonly class IbexaSetupCommand
{
    private const string UPSUN_RESOURCES_PATH = __DIR__ . '/../../../resources/upsun';

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Install Upsun configuration files')]
        bool $upsun = false,
    ): int {
        if ($upsun === false) {
            $io->warning('No cloud provider was chosen.');

            return Command::SUCCESS;
        }

        $io->info('Installing Upsun config files...');

        $fileSystem = new Filesystem();

        $files = $this->getFiles();

        $progressBar = new ProgressBar($io);
        $progressBar->start($files->count());
        foreach ($files as $file) {
            $targetPathname = $this->projectDir . '/' . $file->getRelativePathname();
            if ($fileSystem->exists($targetPathname)) {
                $io->info(
                    sprintf("File '%s' exists and has been overwritten", $file->getRelativePathname()),
                );
            }

            $fileSystem->copy($file->getPathname(), $targetPathname, true);
            $progressBar->advance();
        }

        $progressBar->finish();

        $io->info('Upsun config files installed successfully');

        return Command::SUCCESS;
    }

    private function getFiles(): Finder
    {
        $finder = new Finder();
        $finder
            ->in(self::UPSUN_RESOURCES_PATH)
            ->ignoreDotFiles(false)
            ->followLinks()
            ->files();

        return $finder;
    }
}

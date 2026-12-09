<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Bundle\Cloud;

use Ibexa\Bundle\Cloud\DependencyInjection\UpsunEnvVarLoader;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class IbexaCloudBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // runs before the extensions load, so parameters resolved from $_SERVER at compile time see the relationships
        $this->populateEnvVars();
    }

    public function boot(): void
    {
        $this->populateEnvVars();
    }

    private function populateEnvVars(): void
    {
        $dotEnvVars = array_flip(
            explode(',', $_SERVER['SYMFONY_DOTENV_VARS'] ?? $_ENV['SYMFONY_DOTENV_VARS'] ?? '')
        );

        $envVars = (new UpsunEnvVarLoader())->loadEnvVars();
        foreach ($envVars as $name => $value) {
            // an environment variable that Dotenv did not set is the operator's own, and wins over
            // the relationships
            if (array_key_exists($name, $_SERVER) && !isset($dotEnvVars[$name])) {
                continue;
            }

            $value = (string) $value;

            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

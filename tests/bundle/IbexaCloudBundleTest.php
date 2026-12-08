<?php

/**
 * @copyright Copyright (C) Ibexa AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace Ibexa\Tests\Bundle\Cloud;

use Ibexa\Bundle\Cloud\IbexaCloudBundle;
use Ibexa\Bundle\Core\Session\Handler\NativeSessionHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @covers \Ibexa\Bundle\Cloud\IbexaCloudBundle
 */
final class IbexaCloudBundleTest extends TestCase
{
    private const array SESSION_ENV_VARS = ['SESSION_HANDLER_ID', 'SESSION_SAVE_PATH'];

    /** @var array<string, mixed> */
    private array $originalServer;

    /** @var array<string, mixed> */
    private array $originalEnv;

    /** @var array<string, string> */
    private array $originalProcessEnv;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalServer = $_SERVER;
        $this->originalEnv = $_ENV;
        $this->originalProcessEnv = getenv();

        $_SERVER['PLATFORM_RELATIONSHIPS'] = $this->encode(
            [
                'rediscache' => [
                    [
                        'scheme' => 'redis',
                        'host' => 'rediscache.internal',
                        'port' => 6379,
                    ],
                ],
            ]
        );
        $_SERVER['PLATFORM_ROUTES'] = $this->encode([]);

        foreach (array_merge(self::SESSION_ENV_VARS, ['SYMFONY_DOTENV_VARS']) as $name) {
            unset($_SERVER[$name], $_ENV[$name]);
        }
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->originalServer;
        $_ENV = $this->originalEnv;

        // the bundle populates the process environment too, so restore every name it may have
        // touched, not only the session ones
        foreach (array_keys(getenv()) as $name) {
            if (!array_key_exists($name, $this->originalProcessEnv)) {
                putenv($name);
            }
        }

        foreach ($this->originalProcessEnv as $name => $value) {
            putenv($name . '=' . $value);
        }

        parent::tearDown();
    }

    /**
     * @param array<string, string> $presetEnvVars
     * @param array<string, string|null> $expectedEnvVars
     *
     * @dataProvider provideForTestBuild
     */
    public function testBuild(
        bool $onUpsun,
        array $presetEnvVars,
        array $expectedEnvVars
    ): void {
        if (!$onUpsun) {
            unset($_SERVER['PLATFORM_RELATIONSHIPS'], $_SERVER['PLATFORM_ROUTES']);
        }

        foreach ($presetEnvVars as $name => $value) {
            $_SERVER[$name] = $value;
        }

        $bundle = new IbexaCloudBundle();
        $bundle->build(self::createStub(ContainerBuilder::class));

        foreach ($expectedEnvVars as $name => $value) {
            if ($value === null) {
                self::assertArrayNotHasKey($name, $_SERVER);
            } else {
                self::assertSame($value, $_SERVER[$name]);
            }
        }
    }

    /**
     * @return iterable<string, array{bool, array<string, string>, array<string, string|null>}>
     */
    public function provideForTestBuild(): iterable
    {
        $fromRelationship = [
            'SESSION_HANDLER_ID' => NativeSessionHandler::class,
            'SESSION_SAVE_PATH' => 'rediscache.internal:6379',
        ];

        $fromDotEnv = [
            'SESSION_HANDLER_ID' => 'session.handler.native_file',
            'SESSION_SAVE_PATH' => '/app/var/sessions/prod',
        ];

        yield 'nothing set' => [true, [], $fromRelationship];

        yield 'values from .env' => [
            true,
            $fromDotEnv + ['SYMFONY_DOTENV_VARS' => 'SESSION_HANDLER_ID,SESSION_SAVE_PATH'],
            $fromRelationship,
        ];

        yield 'values set outside .env' => [true, $fromDotEnv, $fromDotEnv];

        yield 'outside Upsun' => [
            false,
            ['SESSION_HANDLER_ID' => 'session.handler.native_file'],
            ['SESSION_HANDLER_ID' => 'session.handler.native_file', 'SESSION_SAVE_PATH' => null],
        ];
    }

    public function testBootPopulatesSessionEnvVars(): void
    {
        $bundle = new IbexaCloudBundle();
        $bundle->boot();

        self::assertSame(NativeSessionHandler::class, $_SERVER['SESSION_HANDLER_ID']);
        self::assertSame('rediscache.internal:6379', $_SERVER['SESSION_SAVE_PATH']);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function encode(array $payload): string
    {
        return base64_encode(json_encode($payload, JSON_THROW_ON_ERROR));
    }
}

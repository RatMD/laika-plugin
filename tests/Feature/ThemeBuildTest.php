<?php declare(strict_types=1);

namespace RatMD\Laika\Tests\Feature;

use ApplicationException;
use RatMD\Laika\Support\ThemeBuild;
use RatMD\Laika\Tests\TestCase;

class ThemeBuildTest extends TestCase
{
    /**
     * Only local and development environments may enable builds.
     * @return void
     */
    public function testBuildEnvironmentPolicy(): void
    {
        $this->assertSame('build', config('ratmd.laika::build.script'));
        config(['ratmd.laika::build.enabled' => true]);

        foreach (['local', 'development'] as $environment) {
            app()['env'] = $environment;
            $this->assertNull(ThemeBuild::disabledReason());
        }

        config(['ratmd.laika::build.enabled' => false]);
        $this->assertNotNull(ThemeBuild::disabledReason());

        config(['ratmd.laika::build.enabled' => true]);
        app()['env'] = 'staging';
        $this->assertNotNull(ThemeBuild::disabledReason());

        app()['env'] = 'production';
        $this->assertSame('Disabled on production', ThemeBuild::disabledReason());
        $this->expectExceptionMessage('Disabled on production');
        new ThemeBuild(__DIR__);
    }

    /**
     * Reject shell arguments before looking up any executables.
     * @return void
     */
    public function testBuildRequiresAScriptName(): void
    {
        app()['env'] = 'local';
        config(['ratmd.laika::build.enabled' => true, 'ratmd.laika::build.script' => 'build --watch']);
        $this->expectException(ApplicationException::class);
        $this->expectExceptionMessage('Configure a valid npm script name');
        new ThemeBuild(__DIR__);
    }

    /**
     * Check the configured process without requiring Node.js on the test runner.
     * @return void
     */
    public function testExternalBuildProject(): void
    {
        app()['env'] = 'development';
        $directory = realpath(__DIR__ . '/../Fixtures/npm-project');
        config(['ratmd.laika::build' => [
            'enabled' => true,
            'directory' => $directory,
            'node' => PHP_BINARY,
            'npm' => PHP_BINARY,
            'script' => 'check',
            'timeout' => 45,
        ]]);

        $build = new ThemeBuild(__DIR__);
        $process = $build->process();
        $this->assertSame('check', $build->script);
        $this->assertSame('node --version', $build->command);
        $this->assertSame($directory, $process->getWorkingDirectory());
        $this->assertEquals(45, $process->getTimeout());
        $this->assertStringStartsWith(dirname(PHP_BINARY), $process->getEnv()['PATH']);
    }
}

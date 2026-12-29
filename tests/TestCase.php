<?php declare(strict_types=1);

namespace RatMD\Laika\Tests;

use Illuminate\Testing\TestResponse;
use October\Rain\Foundation\Application;
use RatMD\Laika\Payload\TokenValue;

abstract class TestCase extends \PluginTestCase
{
    /**
     * @inheritdoc
    */
    protected $useTransactions = true;
    
    /**
     * @inheritdoc
     */
    protected $autoMigrateTailor = true;

    /**
     * Refuse to migrate a persistent database, even with cached application configuration.
     * @return Application 
     * @throws \LogicException 
     */
    public function createApplication(): Application
    {
        /** @var Application $app */
        $app = parent::createApplication();
        $connection = $app['db']->connection();
        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new \LogicException('Laika tests require an in-memory SQLite connection.');
        }

        if ($path = getenv('LAIKA_TEST_PLUGINS_PATH')) {
            $app->usePluginsPath($path);
            \Manifest::forget(\System\Classes\PluginManager::MANIFEST_PLUGINS);
        }
        \Tailor\Classes\Blueprint::setDefaultDatasource(__DIR__.'/Fixtures/blueprints');
        
        $app->useThemesPath(__DIR__.'/Fixtures/themes');
        $app['config']->set('cms.active_theme', 'laika-test');
        return $app;
    }

    /**
     * October versions before 4.4 require explicit blueprint migrations.
     * @return void 
     */
    public function setUp(): void
    {
        parent::setUp();
        if (!property_exists(\PluginTestCase::class, 'autoMigrateTailor')) {
            $this->migrateTailor();
        }
    }

    /**
     * Pest generates test classes outside the plugin path used by October for discovery.
     * @return string 
     */
    protected function guessPluginCodeFromTest(): string
    {
        return 'RatMD.Laika';
    }

    /**
     * Request a navigation payload using a token issued by Laika.
     * @param string $url 
     * @param array $only 
     * @param array $require 
     * @return TestResponse 
     */
    protected function laika(string $url, array $only = [], array $require = []): TestResponse
    {
        return $this->get($url, $this->laikaHeaders($only, $require));
    }

    /**
     * Share navigation headers with October AJAX requests.
     * @param array $only 
     * @param array $require 
     * @return array 
     */
    protected function laikaHeaders(array $only = [], array $require = []): array
    {
        return [
            'X-Laika' => '1',
            'X-Laika-Token' => explode('|', (new TokenValue)->toPayload(), 2)[1],
            'X-Laika-Only' => implode(',', $only),
            'X-Laika-Require' => implode(',', $require),
        ];
    }
}

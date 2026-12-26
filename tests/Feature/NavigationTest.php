<?php declare(strict_types=1);

namespace RatMD\Laika\Tests\Feature;

use RatMD\Laika\Tests\TestCase;

class NavigationTest extends TestCase
{
    /**
     * Render the initial HTML without a Vite server.
     * @return void 
     */
    public function testRendersVueShell(): void
    {
        $this->withoutExceptionHandling()->get('/')->assertOk()->assertSee('data-laika', false);
    }

    /**
     * Return the same page as JSON on client navigation.
     * @return void 
     */
    public function testReturnsNavigationPayload(): void
    {
        $this->withoutExceptionHandling();
        $this->laika('/')->assertOk()->assertHeader('X-Laika', '1')->assertJsonPath('page.title', 'Fixture');
    }

    /**
     * Anonymous navigation without a token must fail before rendering.
     * @return void 
     */
    public function testMissingToken(): void
    {
        $this->getJson('/', ['X-Laika' => '1'])->assertUnauthorized();
    }

    /**
     * A component can prevent caching for a private page.
     * @return void 
     */
    public function testPrivateNavigation(): void
    {
        $response = $this->laika('/private')->assertOk();
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    /**
     * Include public tab defaults while omitting sensitive theme fields.
     * @return void 
     */
    public function testThemeOptions(): void
    {
        $this->laika('/', ['page.title'], ['theme.options'])->assertOk()
            ->assertJsonPath('theme.options.limit', 2)
            ->assertJsonMissingPath('theme.options.secret')
            ->assertJsonPath('page.title', 'Fixture');
    }

    /**
     * Return the post-handler payload inside the native October AJAX envelope.
     * @return void 
     */
    public function testAjaxPayload(): void
    {
        $this->post('/', ['value' => 21], $this->laikaHeaders(['page.props.result']) + [
            'X-AJAX-HANDLER' => 'onTest',
            'X-Requested-With' => 'XMLHttpRequest',
            'X-CSRF-TOKEN' => csrf_token(),
            'Accept' => 'application/json',
        ])->assertOk()->assertJsonPath('__laika.page.props.result', 42);
    }
}

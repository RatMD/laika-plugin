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

    /** 
     * Return requested partials and flash messages as client operations. 
     * @return void 
     */
    public function testAjaxOperations(): void
    {
        $response = $this->post('/', [], $this->laikaHeaders() + [
            'X-AJAX-HANDLER' => 'onFeedback',
            'X-AJAX-PARTIALS' => 'greeting',
            'X-AJAX-FLASH' => '1',
            'X-Requested-With' => 'XMLHttpRequest',
            'X-CSRF-TOKEN' => csrf_token(),
            'Accept' => 'application/json',
        ])->assertOk();
        $ops = array_column($response->json('__ajax.ops'), null, 'op');
        self::assertSame('greeting', $ops['partial']['name']);
        self::assertSame('Hello', trim($ops['partial']['html']));
        self::assertSame('Saved', $ops['flash']['text']);
    }

    /** 
     * Render a CMS partial with caller-supplied parameters. 
     * @return void 
     */
    public function testRenderPartial(): void
    {
        $this->assertRenderedHtml('onLaikaRenderPartial', 'greeting', 'Hello Vue');
    }

    /** 
     * Preserve top-level HTML alongside the navigation payload. 
     * @return void 
     */
    public function testRenderContent(): void
    {
        $this->assertRenderedHtml('onLaikaRenderContent', 'greeting.htm', 'Hello Laika');
    }

    /** 
     * Exercise the request headers sent by the Vue client. 
     * @param string $handler 
     * @param string $name 
     * @param string $expected 
     * @return void 
     */
    private function assertRenderedHtml(string $handler, string $name, string $expected): void
    {
        $response = $this->post('/', ['name' => $name, 'parameters' => ['name' => 'Vue']], $this->laikaHeaders() + [
            'X-AJAX-HANDLER' => $handler,
            'X-Requested-With' => 'XMLHttpRequest',
            'X-CSRF-TOKEN' => csrf_token(),
            'Accept' => 'application/json',
        ])->assertOk()->assertJsonStructure(['html', '__laika']);
        self::assertSame($expected, trim($response->json('html')));
    }
}

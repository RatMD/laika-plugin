<?php declare(strict_types=1);

namespace RatMD\Laika\Tests\Feature;

use RatMD\Laika\Laika;
use RatMD\Laika\Payload\PageValue;
use RatMD\Laika\Services\Context;
use RatMD\Laika\Services\ContextResolver;
use RatMD\Laika\Services\Payload;
use RatMD\Laika\Services\Shared;
use RatMD\Laika\Tests\TestCase;

final class PayloadTest extends TestCase
{
    /**
     * Simulate a partial navigation with overlapping only and require paths.
     * @return Context 
     */
    private function partial(): Context
    {
        $context = new Context;
        app(ContextResolver::class)->set($context);
        request()->headers->set('X-Laika', '1');
        request()->headers->set('X-Laika-Only', 'page.props.count,components.blog.props.posts,shared.user.name');
        request()->headers->set('X-Laika-Require', 'page.props.empty,components.blog.props.posts');

        return $context;
    }

    /**
     * Respect path boundaries and bypass filtering for initial and forced visits.
     * @return void 
     */
    public function testRequestedPaths(): void
    {
        app(ContextResolver::class)->set(new Context);
        self::assertTrue(Laika::needs('page.props.expensive'));
        $this->partial();
        self::assertTrue(Laika::needs('page.props'));
        self::assertFalse(Laika::needs('page.props.counter'));
        self::assertTrue(Laika::needs('components.blog.props.posts.data'));
        self::assertFalse(Laika::needs('components.post'));

        request()->headers->set('X-Laika-Force', '1');
        self::assertTrue(Laika::needs('page.props.expensive'));
    }

    /**
     * Keep deferred values through Twig context replacement without resolving unrelated providers.
     * @return void 
     */
    public function testDeferredProps(): void
    {
        $context = $this->partial();
        Laika::prop('count', static fn (): int => 0);
        Laika::prop('empty', null);
        Laika::prop('expensive', static fn (): never => self::fail('Unrequested prop resolved'));
        $twig = clone $context;
        $twig->props = [];
        app(ContextResolver::class)->set($twig);
        self::assertSame($context->props, app(Context::class)->props);

        $payload = new Payload;
        $payload->register('page', PageValue::class);
        $payload->register('unrequested', 'DoNotConstructThisProvider');
        self::assertSame(['page' => ['props' => ['count' => 0, 'empty' => null]]], $payload->toArray());
    }

    /**
     * Keep patch headers independent of list size.
     * @return void 
     */
    public function testResponsePaths(): void
    {
        $context = $this->partial();
        foreach ([[], array_fill(0, 1000, ['title' => 'Blog'])] as $posts) {
            $paths = $context->responsePaths([
                'page' => ['props' => ['count' => 0, 'empty' => null]],
                'components' => ['blog' => ['props' => ['posts' => $posts]]],
                'shared' => ['user' => ['name' => 'Alex']],
            ]);
            self::assertSame([
                'page.props.count', 'page.props.empty', 'components.blog.props.posts', 'shared.user.name',
            ], $paths);
        }
        self::assertSame([], $context->responsePaths(['components' => []]));
    }

    /**
     * Project only selected shared keys without executing other callbacks.
     * @return void 
     */
    public function testSharedProps(): void
    {
        $this->partial();
        $shared = new Shared;
        $shared->always('user', ['name' => 'Alex', 'extra' => 'omit']);
        $shared->always('ignored', static fn (): never => self::fail('Unrequested entry resolved'));
        self::assertSame(['user' => ['name' => 'Alex']], $shared->toArray(['user.name']));
    }
}

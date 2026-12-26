<?php declare(strict_types=1);

namespace RatMD\Laika\Classes;

use RatMD\Laika\Enums\PayloadMode;
use RatMD\Laika\Services\Context;
use RatMD\Laika\Services\Head;
use RatMD\Laika\Services\Shared;

class LaikaFactory
{
    /**
     * No cache constant.
     */
    private const NO_CACHE = 'laika.noCache';

    /**
     * Connect the shared property and document head services.
     * @param Shared $shared
     * @param Head $head
     */
    public function __construct(
        protected readonly Shared $shared,
        protected readonly Head $head,
    ) { }

    /**
     * Check whether the current visit needs this payload branch.
     * @param string $path 
     * @return bool 
     */
    public function needs(string $path): bool
    {
        return app(Context::class)->needs($path);
    }

    /**
     * Register a page prop, evaluating closures only when the prop is included.
     * @param string $key 
     * @param mixed $value 
     * @return void 
     */
    public function prop(string $key, mixed $value): void
    {
        app(Context::class)->props[$key] = $value;
    }

    /**
     * Prevent storage of this response. A false condition leaves earlier decisions intact.
     * @param bool $condition
     * @return void
     */
    public function noCache(bool $condition = true): void
    {
        if ($condition) {
            request()->attributes->set(self::NO_CACHE, true);
        }
    }

    /**
     * Check whether any participant disabled storage for the current response.
     * @return bool
     */
    public function isNoCache(): bool
    {
        return request()->attributes->getBoolean(self::NO_CACHE);
    }

    /**
     * Add a shared property.
     * @param string $key
     * @param mixed $value
     * @param PayloadMode $mode
     * @param ?callable $condition
     * @return Shared
     */
    public function share(string $key, mixed $value, PayloadMode $mode = PayloadMode::ALWAYS, ?callable $condition = null): Shared
    {
        return $this->shared->share($key, $value, $mode, $condition);
    }

    /**
     * Add a shared property (included in every request).
     * @param string $key
     * @param mixed $value
     * @param null|callable $condition
     * @return Shared
     */
    public function shareAlways(string $key, mixed $value, ?callable $condition = null): Shared
    {
        return $this->shared->always($key, $value, $condition);
    }

    /**
     * Add a shared property (included in initial / force requests only).
     * @param string $key
     * @param mixed $value
     * @param null|callable $condition
     * @return Shared
     */
    public function shareOnce(string $key, mixed $value, ?callable $condition = null): Shared
    {
        return $this->shared->once($key, $value, $condition);
    }

    /**
     * Add a shared property using a condition.
     * @param string $key
     * @param mixed $value
     * @param callable $condition
     * @return Shared
     */
    public function shareWhen(string $key, mixed $value, callable $condition): Shared
    {
        return $this->shared->when($key, $value, $condition);
    }

    /**
     * Add a shared property using a condition.
     * @param string $key
     * @param mixed $value
     * @param callable $condition
     * @return Shared
     */
    public function shareUnless(string $key, mixed $value, callable $condition): Shared
    {
        return $this->shared->unless($key, $value, $condition);
    }

    /**
     * Flush the shared object storage.
     * @return Shared
     */
    public function flushShared(): Shared
    {
        return $this->shared->flush();
    }

    /**
     * Register a meta tag in the document head.
     * @param array $attrs
     * @return Head
     */
    public function meta(array $attrs)
    {
        return $this->head->meta($attrs);
    }

    /**
     * Register a link tag in the document head.
     * @param array $attrs
     * @return Head
     */
    public function link(array $attrs)
    {
        return $this->head->link($attrs);
    }

    /**
     * Register an inline stylesheet.
     * @param array $attrs
     * @param string $content
     * @return Head
     */
    public function style(array $attrs, string $content)
    {
        return $this->head->style($attrs, $content);
    }

    /**
     * Register an external script.
     * @param array $attrs
     * @return Head
     */
    public function script(array $attrs)
    {
        return $this->head->script($attrs);
    }

    /**
     * Register an inline script.
     * @param array $attrs
     * @param string $content
     * @return Head
     */
    public function inlineScript(array $attrs, string $content)
    {
        return $this->head->inlineScript($attrs, $content);
    }
}

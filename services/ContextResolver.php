<?php declare(strict_types=1);

namespace RatMD\Laika\Services;

use RuntimeException;

class ContextResolver
{
    /**
     * CMS context bound to the current request.
     * @var null|Context
     */
    private ?Context $current = null;

    /**
     * Set the current CMS context.
     * @param Context $context
     * @return void
     */
    public function set(Context $context): void
    {
        // Twig enriches the controller context after page hooks have registered deferred props.
        if ($this->current && $this->current->controller === $context->controller &&
            $this->current->page === $context->page) {
            $context->props += $this->current->props;
        }
        $this->current = $context;
    }

    /**
     * Check whether the current request has a CMS context.
     * @return bool
     */
    public function has(): bool
    {
        return $this->current !== null;
    }

    /**
     * Return the current CMS context.
     * @return Context
     * @throws RuntimeException
     */
    public function get(): Context
    {
        if (!$this->current) {
            throw new RuntimeException('Laika Context was not initialized for this request.');
        }

        return $this->current;
    }

    /**
     * Discard the current CMS context.
     * @return void
     */
    public function clear(): void
    {
        $this->current = null;
    }
}

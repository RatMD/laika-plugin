<?php declare(strict_types=1);

namespace RatMD\Laika\Payload;

use RatMD\Laika\Contracts\PayloadProvider;
use RatMD\Laika\Enums\PayloadMode;
use RatMD\Laika\Services\Shared;

class SharedValue implements PayloadProvider
{
    /**
     * Prepare the provider for shared properties.
     * @param Shared $shared
     */
    public function __construct(
        protected Shared $shared
    ) { }

    /**
     * Specify when to include this provider in the payload.
     * @return PayloadMode
     */
    public function getMode(): PayloadMode
    {
        return PayloadMode::ALWAYS;
    }

    /**
     * Return shared properties.
     * @param array|null $only
     * @return mixed
     */
    public function toPayload(?array $only = null): mixed
    {
        return $this->shared->toArray($only);
    }
}

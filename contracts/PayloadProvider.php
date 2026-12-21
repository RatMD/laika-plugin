<?php declare(strict_types=1);

namespace RatMD\Laika\Contracts;

use RatMD\Laika\Enums\PayloadMode;

interface PayloadProvider
{
    /**
     * Specify when to include this provider in the payload.
     * @return PayloadMode
     */
    public function getMode(): PayloadMode;

    /**
     * Return payload data.
     * @param null|array $only
     * @return mixed
     */
    public function toPayload(?array $only = null): mixed;
}

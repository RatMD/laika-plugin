<?php declare(strict_types=1);

namespace RatMD\Laika\Contracts;

interface PartialArrayable
{
    /**
     * Serialize the selected paths.
     * @param null|string[] $only
     * @return array
     */
    public function toArray(?array $only = null): array;
}

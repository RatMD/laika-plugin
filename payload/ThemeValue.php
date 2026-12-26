<?php declare(strict_types=1);

namespace RatMD\Laika\Payload;

use RatMD\Laika\Contracts\PayloadProvider;
use RatMD\Laika\Enums\PayloadMode;
use RatMD\Laika\Services\Context;
use RatMD\Laika\Support\ThemeOptions;

/**
 * Current theme details.
 */
class ThemeValue implements PayloadProvider
{
    /**
     * Prepare the provider for active theme settings.
     * @param Context $context
     */
    public function __construct(
        protected Context $context
    ) { }

    /**
     * Specify when to include this provider in the payload.
     * @return PayloadMode
     */
    public function getMode(): PayloadMode
    {
        return PayloadMode::ONCE;
    }

    /**
     * Return active theme settings.
     * @param array|null $only
     * @return mixed
     */
    public function toPayload(?array $only = null): mixed
    {
        $themeConfig = $this->context->theme->getConfig() ?? [];
        $result = [
            'name'          => $themeConfig['name'] ?? null,
            'description'   => $themeConfig['description'] ?? null,
            'homepage'      => $themeConfig['homepage'] ?? null,
            'author'        => $themeConfig['author'] ?? null,
            'authorCode'    => $themeConfig['authorCode'] ?? null,
            'code'          => $themeConfig['code'] ?? null,
            'options'       => $this->context->theme ? ThemeOptions::values($this->context->theme) : [],
        ];

        if (is_array($only)) {
            $result = array_intersect_key($result, Context::groupPaths($only));
        }

        return $result;
    }
}

<?php declare(strict_types=1);

namespace RatMD\Laika\Payload;

use Config;
use Lang;
use Url;
use Cms\Classes\Page;
use October\Rain\Support\Str;
use RatMD\Laika\Contracts\PayloadProvider;
use RatMD\Laika\Enums\PayloadMode;
use RatMD\Laika\Services\Context;

/**
 * Current October settings.
 */
class OctoberValue implements PayloadProvider
{
    /**
     * Prepare the provider for October routes and translations.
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
     * Return October routes and translations.
     * @param array|null $only
     * @return mixed
     */
    public function toPayload(?array $only = null): mixed
    {
        $baseUrl = rtrim(Url::to('/'), '/');
        $themeDir = $this->context->theme?->getDirName() ?: 'default';

        // Base Theme URL
        $themesAssetUrl = (string) (Config::get('system.themes_asset_url') ?: '/themes');
        $themeBaseUrl = $baseUrl . rtrim($themesAssetUrl, '/') . '/' . $themeDir;

        // Base Media URL
        $mediaUrl = (string) Config::get('filesystems.disks.media.url', '/storage/app/media');
        $mediaBaseUrl = $baseUrl . rtrim($mediaUrl, '/');

        // Current CMS page params
        $currentParams = [];
        try {
            $routeParams = $this->context->controller?->getRouter()?->getParameters() ?: [];
            foreach ($routeParams as $key => $val) {
                if (is_scalar($val) || $val === null) {
                    $currentParams[$key] = (string) $val;
                }
            }
        } catch (\Throwable $e) {
            $currentParams = [];
        }

        // Collect Pages
        $pages = [];
        try {
            $site = $this->context->site;
            $pagesList = Page::listInTheme($this->context->theme, true);
            $entries = [];

            foreach ($pagesList as $page) {
                /** @var \Cms\Classes\Page $page */
                $identifier = str_replace(
                    '\\',
                    '/',
                    trim($page->getBaseFileName(), '/\\')
                );
                $name = Str::lower($identifier);
                $pattern = (string) ($page->url ?? '');
                if ($site) {
                    try {
                        $translated = $page->methodExists('getTranslatableUrl')
                            ? $page->getTranslatableUrl($site)
                            : \October\Rain\Support\Facades\Event::fire(
                                'cms.sitePicker.overridePattern', [$page, $pattern, $site, $site], true
                            );
                        $pattern = $translated ?: $pattern;
                    } catch (\Throwable $error) {
                        report($error);
                    }
                }

                // Export the public route pattern for the active site while preserving dynamic route placeholders.
                if ($site && $pattern !== '') {
                    $pattern = '/' . ltrim($site->attachRoutePrefix($pattern), '/');
                }

                // Strip constraints only from client-side URL templates.
                $pattern = preg_replace('~(:[\w]+\*?)\|[^/]+~', '$1', $pattern);
                if ($name && $pattern) {
                    $entries[] = [
                        'name' => $name,
                        'alias' => $this->pageAlias($identifier),
                        'pattern' => $pattern,
                        'vue' => str_ends_with($page->getFileName(), '.vue'),
                    ];
                }
            }

            // Canonical October page identifiers always win.
            foreach ($entries as $entry) {
                $pages[$entry['name']] = ['pattern' => $entry['pattern'], 'vue' => $entry['vue']];
            }

            // Add aliases only when they are unique and do not shadow a canonical page identifier.
            $aliases = [];
            foreach ($entries as $entry) {
                $alias = $entry['alias'];

                if ($alias === '' || isset($pages[$alias])) {
                    continue;
                }

                $aliases[$alias] = array_key_exists($alias, $aliases) ? null : $entry['name'];
            }

            foreach ($aliases as $alias => $canonical) {
                if ($canonical !== null) {
                    $pages[$alias] = $pages[$canonical];
                }
            }
        } catch (\Throwable $exc) {
            report($exc);
        }

        $result = [
            'baseUrl'       => $baseUrl,
            'themeBaseUrl'  => $themeBaseUrl,
            'mediaBaseUrl'  => $mediaBaseUrl,
            'relativeLinks' => (bool) Config::get('system.relative_links', false),
            'pages'         => $pages,
            'currentParams' => $currentParams,
            'resizer'       => [
                'mode'      => 'route',
                'basePath'  => '/resize'
            ],
            'linkTypes'     => [],
            'fallbackLocale'=> app()->getFallbackLocale(),
            'strings'       => $this->collectStrings()
        ];

        if (is_array($only)) {
            $result = array_intersect_key($result, array_flip($only));
        }

        return $result;
    }

    /**
     * Return a kebab-case alias while preserving nested page paths.
     * @param string $name
     * @return string
     */
    private function pageAlias(string $name): string
    {
        $segments = explode('/', str_replace('\\', '/', $name));

        return implode(
            '/',
            array_map(
                static fn (string $segment): string => Str::kebab($segment),
                $segments
            )
        );
    }

    /**
     * Load the theme translation keys and resolve their localized strings.
     * @return array
     * @throws \RuntimeException
     */
    public function collectStrings(): array
    {
        $currentLocale = trim((string) (
            $this->context->site?->locale ?: request()->getLocale()
        ));
        if ($currentLocale === '') {
            throw new \RuntimeException('Current locale is empty.');
        }

        $fallbackLocale = trim((string) (
            $this->context->site?->fallback_locale ?: app()->getFallbackLocale()
        ));
        if ($currentLocale === $fallbackLocale || empty($fallbackLocale)) {
            $fallbackLocale = null;
        }

        $i18nFile = themes_path($this->context->theme->getDirName() . '/resources/laika.i18n.json');
        if (!is_file($i18nFile)) {
            return [$currentLocale => []];
        }

        $json = (string) file_get_contents($i18nFile);
        $i18n = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        if (!isset($i18n['keys']) || !is_array($i18n['keys'])) {
            throw new \RuntimeException("Invalid laika.i18n.json: expected { keys: string[] }");
        }

        // Normalize Keys
        $keys = [];
        foreach ($i18n['keys'] as $val) {
            $str = is_string($val) ? trim($val) : '';
            if ($str !== '') {
                $keys[] = $str;
            }
        }
        $keys = array_values(array_unique($keys));

        // Fetch Strings
        $strings = [];
        $strings[$currentLocale] = $this->resolveKeysToStrings($keys, $currentLocale);

        if ($fallbackLocale !== null && $fallbackLocale !== '' && $fallbackLocale !== $currentLocale) {
            $strings[$fallbackLocale] = $this->resolveKeysToStrings($keys, $fallbackLocale);
        }

        ksort($strings);
        foreach ($strings as $loc => $map) {
            ksort($map);
            $strings[$loc] = $map;
        }
        return $strings;
    }

    /**
     * Translate extracted keys for the requested locale.
     * @param array $keys
     * @param string $locale
     * @return array
     */
    private function resolveKeysToStrings(array $keys, string $locale): array
    {
        $result = [];

        foreach ($keys as $key) {
            $value = Lang::get($key, [], $locale);

            if (is_string($value) && $value === $key) {
                continue;
            }

            if (is_string($value) || is_numeric($value)) {
                $result[$key] = (string) $value;
            }
        }

        return $result;
    }
}

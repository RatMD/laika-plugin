<?php declare(strict_types=1);

namespace RatMD\Laika\Services;

use Site;
use Cms\Classes\Controller;
use Cms\Classes\Layout;
use Cms\Classes\Page;
use Cms\Classes\Theme;
use Cms\Classes\ThisVariable;
use Illuminate\Support\Facades\Request;
use October\Rain\Support\Arr;
use October\Rain\Support\Str;
use System\Models\SiteDefinition;

class Context
{
    /**
     * Build payload from October Twig context.
     * @param array $context
     * @return static
     */
    static public function createFromTwigContext(array $context): static
    {
        return new static(
            thisVar: Arr::get($context, 'this'),
            controller: Arr::get($context, 'this.controller') ?? Arr::get($context, 'controller'),
            layout: Arr::get($context, 'this.layout') ?? Arr::get($context, 'layout'),
            page: Arr::get($context, 'this.page') ?? Arr::get($context, 'page'),
            theme: Arr::get($context, 'this.theme') ?? Arr::get($context, 'theme'),
        );
    }

    /**
     * Build payload from controller and page objects.
     * @param Controller $controller
     * @param Page|null $page
     * @return static
     */
    static public function createFromController(Controller $controller, ?Page $page = null): static
    {
        $layout = null;
        if (!empty($page)) {
            $layout = $controller->vars['this']['layout'] ?? $controller->getLayout();
        }

        return new static(
            controller: $controller,
            layout: $layout,
            page: $page,
        );
    }

    /**
     * Group one level at a time. A whole branch takes precedence over all its children.
     * @param array $paths 
     * @return array 
     */
    static public function groupPaths(array $paths): array
    {
        $map = [];
        foreach ($paths as $path) {
            $path = trim($path);
            if ($path === '' || preg_match('/(^|\.)(__proto__|constructor|prototype)(\.|$)|[\x00-\x20]|\.\.|^\.|\.$/', $path)) {
                continue;
            }
            [$root, $rest] = array_pad(explode('.', $path, 2), 2, null);
            if ($rest === null) {
                $map[$root] = null;
            } elseif (!array_key_exists($root, $map) || $map[$root] !== null) {
                $map[$root][] = $rest;
            }
        }
        return $map;
    }

    /**
     * Return null for the full branch, an empty array for no match, or relative child paths. 
     * @param string $branch 
     * @param null|array $paths 
     * @return null|array 
     */
    static public function selection(string $branch, ?array $paths): ?array
    {
        if ($paths === null) {
            return null;
        }
        $children = [];
        foreach ($paths as $path) {
            if ($branch === $path || str_starts_with($branch, $path.'.')) {
                return null;
            }
            if (str_starts_with($path, $branch.'.')) {
                $children[] = substr($path, strlen($branch) + 1);
            }
        }
        return $children;
    }

    /**
     * Cache required keys
     * @var null|array
     */
    protected ?array $requiredKeysCache = null;

    /**
     * Deferred page values live only for this CMS context.
     * @var array
     */
    public array $props = [];

    /**
     * Capture the CMS objects for the current request.
     * @param null|ThisVariable $thisVar
     * @param null|Controller $controller
     * @param null|Layout $layout
     * @param null|Page $page
     * @param null|Theme $theme
     * @param null|SiteDefinition $site
     */
    public function __construct(
        public ?ThisVariable $thisVar = null,
        public ?Controller $controller = null,
        public ?Layout $layout = null,
        public ?Page $page = null,
        public ?Theme $theme = null,
        public ?SiteDefinition $site = null,
    ) {
        if (empty($thisVar) && !empty($controller)) {
            $this->thisVar = $this->controller->vars['this'] ?? null;
        }
        if (empty($layout) && !empty($controller)) {
            $this->layout = $controller->getLayout();
        }
        if (empty($page) && !empty($controller)) {
            $this->page = $controller->getPage();
        }
        if (empty($theme) && !empty($controller)) {
            $this->theme = $controller->getTheme();
        }
        $this->theme ??= Theme::getActiveTheme();
        if (empty($site)) {
            $this->site = Site::getActiveSite();
        }
    }

    /**
     * Check whether the request selects a subset of the payload.
     * @return bool
     */
    public function isPartialRequest(): bool
    {
        if (Request::header('X-Laika', '0') === '1') {
            return Request::header('X-Laika-Force', '0') !== '1';
        } else {
            return false;
        }
    }

    /**
     * Check whether the request needs the full payload.
     * @return bool
     */
    public function isFullRequest(): bool
    {
        return !$this->isPartialRequest();
    }

    /**
     * Check if root payload value key is required or not.
     * @param string $rootKey
     * @return bool
     */
    public function isRequired(string $rootKey): bool
    {
        if ($this->isPartialRequest()) {
            return array_key_exists($rootKey, $this->requiredKeys());
        } else {
            return true;
        }
    }

    /**
     * Resolve the requested payload paths grouped by root key.
     * @return array|null
     */
    public function requiredKeys(): array|null
    {
        if ($this->isPartialRequest()) {
            if ($this->requiredKeysCache !== null) {
                return $this->requiredKeysCache;
            }

            $paths = explode(',', Request::header('X-Laika-Only', '').','.Request::header('X-Laika-Require', ''));
            return $this->requiredKeysCache = self::groupPaths($paths);
        }
        return null;
    }

    /**
     * Check either side of a branch, e.g. requesting page also needs page.props.
     * @param string $path 
     * @return bool 
     */
    public function needs(string $path): bool
    {
        $keys = $this->requiredKeys();
        if (!$keys) {
            return true;
        }

        [$root, $rest] = array_pad(explode('.', $path, 2), 2, null);
        if (!array_key_exists($root, $keys)) {
            return false;
        } else {
            return $rest === null || self::selection($rest, $keys[$root]) !== [];
        }
    }

    /**
     * Patch complete props (including lists and paginators), never individual array indices.
     * @param array $payload 
     * @return array 
     */
    public function responsePaths(array $payload): array
    {
        $keys = $this->requiredKeys();
        $paths = [];
        foreach ($payload as $root => $value) {
            if (!isset($keys[$root])) {
                $paths[] = $root;
                continue;
            }

            foreach ($keys[$root] as $key) {
                $parts = explode('.', $key);
                $depth = match ($root) {
                    'components' => ($parts[1] ?? '') === 'props' ? 3 : 2,
                    'page' => $parts[0] === 'props' ? 2 : 1,
                    'shared' => count($parts),
                    default => 1,
                };

                $path = implode('.', array_slice($parts, 0, $depth));
                if (is_array($value) && Arr::has($value, $path)) {
                    $paths[] = $root.'.'.$path;
                }
            }
        }
        return array_values(array_unique($paths));
    }

    /**
     * Read a CMS property or its getter.
     * @param mixed $object 
     * @param string|array $prop 
     * @return mixed 
     */
    protected function getObjectProperty(mixed $object, string|array $prop): mixed
    {
        if (!is_object($object)) {
            return null;
        }

        $props = is_string($prop) ? [$prop] : $prop;

        foreach ($props AS $prop) {
            if (isset($object->{$prop})) {
                return $object->{$prop};
            }

            if (method_exists($object, $prop)) {
                try {
                    return $object->{$prop}();
                } catch (\Throwable) {
                    return null;
                }
            }

            $getter = 'get' . Str::studly($prop);
            if (method_exists($object, $getter)) {
                try {
                    return $object->{$getter}();
                } catch (\Throwable) {
                    return null;
                }
            }
        }

        return null;
    }

    /**
     * Read a property from the current layout.
     * @param string|array $prop
     * @return mixed
     */
    public function getLayoutProperty(string|array $prop)
    {
        return $this->getObjectProperty($this->layout, $prop);
    }

    /**
     * Read a property from the current page.
     * @param string|array $prop
     * @return mixed
     */
    public function getPageProperty(string|array $prop)
    {
        return $this->getObjectProperty($this->page, $prop);
    }

    /**
     * Read a property from the current theme.
     * @param string|array $prop
     * @return mixed
     */
    public function getThemeProperty(string|array $prop)
    {
        return $this->getObjectProperty($this->theme, $prop);
    }

    /**
     * Read a property from the current site.
     * @param string|array $prop
     * @return mixed
     */
    public function getSiteProperty(string|array $prop)
    {
        return $this->getObjectProperty($this->site, $prop);
    }
}

<?php declare(strict_types=1);

namespace RatMD\Laika\Payload;

use Cms\Classes\ComponentBase;
use Cms\Components\Resources;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Database\Eloquent\Model;
use October\Rain\Support\Str;
use RatMD\Laika\Contracts\PayloadProvider;
use RatMD\Laika\Enums\PayloadMode;
use RatMD\Laika\Services\Context;
use RatMD\Laika\Services\Head;
use RatMD\Laika\Services\Shared;
use RatMD\Laika\Services\TailorData;
use RatMD\Laika\Support\PHP;
use RatMD\Laika\Support\TailorFields;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tailor\Components\CollectionComponent;
use Tailor\Components\GlobalComponent;
use Tailor\Components\SectionComponent;
use Tailor\Models\RepeaterItem;
use Throwable;

/**
 * Current Page Components.
 */
class ComponentsValue implements PayloadProvider
{
    /**
     * Prepare the provider for component state and rendered markup.
     * @param Context $context
     * @param Shared $shared
     * @param Head $head
     */
    public function __construct(
        protected Context $context,
        protected Shared $shared,
        protected Head $head,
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
     * Index the original Vue layout and page once, with October's page-first precedence.
     * @param null|array $only 
     * @return array 
     */
    public function toPayload(?array $only = null): array
    {
        $layout = $this->context->layout;
        if (empty($layout->components)) {
            $layout = $this->context->controller?->getLayout();
        }
        $components = [];
        foreach ([$layout, $this->context->page] as $template) {
            foreach ($template->components ?? [] as $key => $component) {
                $components[$component->alias ?: $key] = $component;
            }
        }

        $selection = $only ? Context::groupPaths($only) : null;
        $result = [];
        foreach ($components as $alias => $component) {
            if ($selection !== null && !array_key_exists($alias, $selection)) {
                continue;
            }
            if (!$component->__hasRunLifeCycle) {
                $component->runLifeCycle();
            }
            $data = $this->resolveComponent((string) $alias, $component, $selection[$alias] ?? null);
            if ($data !== []) {
                $result[$alias] = $data;
            }
        }
        return $result;
    }

    /**
     * Only materialize the branches the client requested. Restricted components are data-only.
     * @param string $alias 
     * @param ComponentBase $component 
     * @param null|array $paths 
     * @return array 
     */
    private function resolveComponent(string $alias, ComponentBase $component, ?array $paths): array
    {
        $branches = Context::groupPaths($paths ?? []);
        $full = $paths === null;
        $section = $component instanceof SectionComponent || $component instanceof CollectionComponent;
        $tailor = $section || $component instanceof GlobalComponent;
        $limited = $section && TailorFields::enabled($component);
        $data = $full ? ['component' => $component->name, 'alias' => $alias] : [];

        if ($full || array_key_exists('props', $branches)) {
            $keys = isset($branches['props']) ? array_keys(Context::groupPaths($branches['props'])) : null;
            $data['props'] = $this->props($component, $keys, $limited);
        }
        if ($limited) {
            if ($full) {
                $data['dataOnly'] = true;
            }
            return $data;
        }
        if ($full && !$tailor && !$component instanceof Resources) {
            $data['class'] = $component::class;
            $data['options'] = $component->getProperties();
            $lazy = (array) $component->property('lazy', []);
            if ($lazy) {
                $data['methods'] = array_values(array_intersect($lazy, PHP::getDirectPublicClassMethods($component::class)));
                $data['vars'] = array_values(array_diff($lazy, $data['methods']));
            }
        }
        $render = $component->property('render', !$tailor && !$component instanceof Resources);
        if (($full && filter_var($render, FILTER_VALIDATE_BOOLEAN)) || array_key_exists('html', $branches)) {
            $data['html'] = $this->renderComponent($alias);
        }
        return $data;
    }

    /**
     * Resolve native components and Tailor records through the same full and partial path.
     * @param ComponentBase $component 
     * @param null|array $keys 
     * @param bool $limited 
     * @return array 
     * @throws HttpExceptionInterface 
     * @throws Throwable 
     */
    private function props(ComponentBase $component, ?array $keys, bool $limited): array
    {
        try {
            $source = $component;
            if ($component instanceof Resources) {
                return [];
            }
            if ($component instanceof CollectionComponent) {
                $alias = $component->property('as') ?: 'items';
                if ($limited && $keys !== null && !in_array($alias, $keys, true)) {
                    return [];
                }
                [$items, $params] = TailorData::collection($component);
                $props = $limited ? [] : $params;
                if ($keys === null || in_array($alias, $keys, true)) {
                    $props[$alias] = $limited ? TailorFields::project($component, $items) : $items?->toArray();
                }
            } elseif ($component instanceof SectionComponent) {
                $source = TailorData::section($component);
                if (!$source) {
                    return [];
                }
                $relations = TailorFields::relations($component, $keys);
                if ($relations) {
                    self::loadRelations($source, $relations);
                }
                if ($limited) {
                    return TailorFields::project($component, $source, $keys);
                }
                $props = $keys === null ? $this->normalize($source)
                    : $this->normalize(TailorFields::attributes($source, $keys, true));
            } elseif ($component instanceof GlobalComponent) {
                $source = $component->getPrimaryRecord();
                if (!$source) {
                    return [];
                }
                $fields = $source->getFieldsetColumnNames();
                $props = $source->only($keys === null ? $fields : array_intersect($fields, $keys));
            } else {
                $props = $component->getPageVars();
            }

            if (!$limited) {
                $this->resolveAccessors($component, $source, $keys, $props);
            }
            return $keys === null ? $props : array_intersect_key($props, array_flip($keys));
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            if (app()->hasDebugModeEnabled() && !app()->isProduction()) {
                throw $exception;
            }
            report($exception);
            return [];
        }
    }

    /**
     * Invoke only template-configured accessors, never a method named by a request header.
     * @param ComponentBase $component 
     * @param object $source 
     * @param null|array $keys 
     * @param array &$props 
     * @return void 
     */
    private function resolveAccessors(ComponentBase $component, object $source, ?array $keys, array &$props): void
    {
        $paths = (array) $component->property('eager', []);
        if ($keys !== null) {
            $paths = array_merge($paths, (array) $component->property('lazy', []));
        }
        foreach (array_unique($paths) as $path) {
            if (!is_string($path) || $path === '') {
                continue;
            }
            [$name, $filter] = array_pad(explode('.', $path, 2), 2, null);
            if ($keys !== null && !in_array($name, $keys, true)) {
                continue;
            }
            try {
                $value = method_exists($source, $name) ? $source->{$name}() : $source->{$name};
                $props[$name] = $this->normalize($filter ? $value?->{$filter}() : $value);
            } catch (\Throwable $exception) {
                report($exception);
                $props[$name] = null;
            }
        }
    }

    /**
     * Mixed Tailor blocks have different relation definitions for each content group.
     * @param Model $record 
     * @param array $relations 
     * @return void 
     */
    private static function loadRelations(Model $record, array $relations): void
    {
        $groups = [];
        foreach ($relations as $path) {
            [$root, $rest] = array_pad(explode('.', $path, 2), 2, null);
            $groups[$root] ??= [];
            if ($rest !== null) {
                $groups[$root][] = $rest;
            }
        }
        foreach ($groups as $name => $nested) {
            $record->loadMissing($name);
            $items = $record->getRelation($name);
            if (!$nested || !$items) {
                continue;
            }
            if ($items instanceof Models && $items->first() instanceof RepeaterItem) {
                foreach ($items->groupBy('content_group') as $group) {
                    $paths = array_filter($nested, static fn (string $path): bool =>
                        $group->first()->hasRelation(explode('.', $path, 2)[0]));
                    if ($paths) {
                        $group->loadMissing(array_values($paths));
                    }
                }
            } else {
                $items->loadMissing($nested);
            }
        }
    }

    /**
     * Preserve nested-form accessors without discovering and querying every repeater relation.
     * @param mixed $value 
     * @return mixed 
     */
    private function normalize(mixed $value): mixed
    {
        if ($value instanceof \Illuminate\Support\Collection) {
            $value = $value->all();
        }
        if (is_array($value)) {
            return array_map($this->normalize(...), $value);
        }
        if (!$value instanceof Model) {
            return $value;
        }

        if (!$value instanceof RepeaterItem && !method_exists($value, 'getFieldsetColumnNames')) {
            return $value->toArray();
        }

        // A repeater's host points back to the entire section, including its siblings.
        $result = $value->attributesToArray();
        foreach ($value->getRelations() as $key => $relation) {
            if (($value instanceof RepeaterItem && in_array($key, ['host', 'parent'], true))
                || in_array($key, $value->getHidden(), true)
                || ($value->getVisible() && !in_array($key, $value->getVisible(), true))) {
                continue;
            }
            $result[$key] = $this->normalize($relation);
        }
        
        if (method_exists($value, 'getFieldsetColumnNames')) {
            foreach ($value->getFieldsetColumnNames() as $field) {
                if (!array_key_exists($field, $result) && !$value->hasRelation($field)
                    && !in_array($field, $value->getHidden(), true)
                    && (!$value->getVisible() || in_array($field, $value->getVisible(), true))) {
                    $result[$field] = $this->normalize($value->getAttribute($field));
                }
            }
        }
        return $result;
    }

    /**
     * Render markup through October's native component renderer.
     * @param string $alias 
     * @return string 
     */
    protected function renderComponent(string $alias): string
    {
        try {
            return (string) ($this->context->controller?->renderComponent($alias) ?? '');
        } catch (\Throwable $exception) {
            report($exception);
            return '';
        }
    }

    /**
     * Apply October resources to the document head and shared state.
     * @param Resources $object 
     * @return void 
     */
    public function applyResources(Resources $object): void
    {
        $props = $object->getProperties();

        foreach ($props as $tag => $values) {
            if (!in_array($tag, ['_css', '_js', 'meta', 'vars'], true)
                || !$this->context->needs($tag === 'vars' ? 'shared' : 'page.head')) {
                continue;
            }

            foreach ((array) $values as $key => $value) {
                if ($tag === '_css') {
                    $key = empty($key) ? (string) Str::uuid() : $key;
                    $this->head->link(['id' => $key, 'rel' => 'stylesheet', 'type' => 'text/css', 'href' => $value]);
                } else if ($tag === '_js') {
                    $key = empty($key) ? Str::uuid() : $key;
                    $this->head->script(['id' => $key, 'type' => 'text/javascript', 'src' => $value]);
                } else if ($tag === 'meta') {
                    $this->head->meta(['name' => $key, 'content' => $value]);
                } else if ($tag === 'vars') {
                    $this->shared->share($key, $value);
                }
            }
        }
    }
}

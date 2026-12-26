<?php declare(strict_types=1);

namespace RatMD\Laika\Support;

use Cms\Classes\ComponentBase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Tailor\Models\EntryRecord;

/** 
 * Project the requested attributes before serialization, including nested relations. 
 */
class TailorFields
{
    /** 
     * No field configuration preserves the existing unrestricted component format. 
     * @param ComponentBase $component 
     * @return bool 
     */
    static public function enabled(ComponentBase $component): bool
    {
        $properties = $component->getProperties();
        return array_key_exists('fields', $properties) || array_key_exists('relationFields', $properties);
    }

    /**
     * Limit database work to declared relationships needed by the selected props.
     * @param ComponentBase $component 
     * @param null|array $keys 
     * @return array 
     */
    static public function relations(ComponentBase $component, ?array $keys = null): array
    {
        $allowed = self::enabled($component) ? (array) $component->property('relationFields', []) : null;
        $relations = [];
        foreach ((array) $component->property('relations', []) as $path) {
            if (!is_string($path) || $path === '') {
                continue;
            }
            $root = explode('.', $path, 2)[0];
            if ($keys !== null && !in_array($root, $keys, true)) {
                continue;
            }
            if ($allowed === null || (isset($allowed[$root]) && isset($allowed[$path]))) {
                $relations[] = $path;
            }
        }
        return $relations;
    }

    /**
     * Normalize both fields[] and comma-separated field names.
     * @param mixed $value 
     * @return array 
     */
    static private function names(mixed $value): array
    {
        $names = [];
        foreach ((array) $value as $line) {
            if (!is_string($line)) {
                continue;
            }
            foreach (explode(',', $line) as $name) {
                $name = trim($name);
                if (preg_match('/^[a-zA-Z_]\w*$/D', $name)) {
                    $names[$name] = true;
                }
            }
        }

        return array_keys($names);
    }

    /**
     * Keep paginator metadata while replacing the rows before toArray() can expand them.
     * @param ComponentBase $component 
     * @param mixed $items 
     * @return mixed 
     */
    static public function project(ComponentBase $component, mixed $items, ?array $keys = null): mixed
    {
        $fields = self::names($component->property('fields'));
        $relations = array_map(self::names(...), (array) $component->property('relationFields', []));
        if ($keys !== null) {
            $fields = array_intersect($fields, $keys);
            $relations = array_filter($relations, static fn (string $path): bool =>
                in_array(explode('.', $path, 2)[0], $keys, true), \ARRAY_FILTER_USE_KEY);
        }

        $map = static fn (Model $row): array => self::row($row, $fields, $relations);
        if ($items instanceof LengthAwarePaginator) {
            $copy = clone $items;
            $copy->setCollection($items->getCollection()->map($map));
            return $copy->toArray();
        }

        if ($items instanceof Collection) {
            return $items->map($map)->all();
        } else {
            return $items ? $map($items) : null;
        }
    }

    /**
     * Select attributes and explicitly declared loaded relations, never whole related models.
     * @param Model $row 
     * @param array $fields 
     * @param array $relations 
     * @param string $prefix 
     * @return array 
     */
    static private function row(Model $row, array $fields, array $relations, string $prefix = ''): array
    {
        $result = self::attributes($row, $fields);
        foreach ($row->getRelations() as $key => $value) {
            $path = $prefix.$key;
            if (!array_key_exists($path, $relations) || in_array($key, $row->getHidden(), true) ||
                ($row->getVisible() && !in_array($key, $row->getVisible(), true))) {
                continue;
            }
            
            $columns = $relations[$path];
            $visible = static fn (Model $item): bool => !$item instanceof EntryRecord || $item->status_code === 'published';
            $map = static fn (Model $item): array => self::row($item, $columns, $relations, $path.'.');
            if ($value instanceof Collection) {
                $result[$key] = $value->filter($visible)->map($map)->values()->all();
            } else {
                $result[$key] = $value instanceof Model && $visible($value) ? $map($value) : null;
            }
        }

        return $result;
    }

    /**
     * Read actual attributes and already loaded relations without triggering lazy queries.
     * @param Model $row 
     * @param array $fields 
     * @param bool $includeLoaded 
     * @return array 
     */
    static public function attributes(Model $row, array $fields, bool $includeLoaded = false): array
    {
        $attributes = $row->getAttributes();
        $result = [];
        foreach ($fields as $key) {
            if (in_array($key, $row->getHidden(), true) ||
                ($row->getVisible() && !in_array($key, $row->getVisible(), true))) {
                continue;
            }
            if ($row->relationLoaded($key)) {
                if ($includeLoaded) {
                    $result[$key] = $row->getRelation($key);
                }
            } elseif ((array_key_exists($key, $attributes) || $row->hasGetMutator($key)) &&
                !(method_exists($row, 'hasRelation') && $row->hasRelation($key))) {
                $result[$key] = $row->getAttribute($key);
            }
        }
        return $result;
    }
}

<?php declare(strict_types=1);

namespace RatMD\Laika\Support;

use Cms\Classes\ComponentBase;
use Cms\Classes\Theme;

/** 
 * Resolve the same public settings for Vue and component parameters. 
 */
class ThemeOptions
{
    /**
     * Collect data fields in form order, preserving explicit false and zero values. 
     * @param Theme $theme 
     * @return array 
     */
    static public function values(Theme $theme): array
    {
        $cache = request()->attributes;
        $keyName = 'laika.options.'.\Site::getActiveSite()?->id.'.'.$theme->getDirName();
        if ($cache->has($keyName)) {
            return $cache->get($keyName);
        }
        $config = $theme->getFormConfig();
        $options = [];
        foreach ([$config, $config['tabs'] ?? [], $config['secondaryTabs'] ?? []] as $group) {
            foreach ($group['fields'] ?? [] as $key => $field) {
                $type = $field['type'] ?? 'text';
                if (!is_string($key) || str_starts_with($key, '_') ||
                    in_array($type, ['section', 'partial', 'hint', 'password', 'sensitive'], true) ||
                    ($field['laika'] ?? true) === false) {
                    continue;
                }

                $value = $theme->{$key} ?? $field['default'] ?? null;
                if (in_array($type, ['switch', 'checkbox'], true)) {
                    $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
                }
                if ($type === 'number' && is_numeric($value)) {
                    $value = max($field['min'] ?? -INF, min($field['max'] ?? INF, $value + 0));
                }
                $options[$key] = $value;
            }
        }

        $cache->set($keyName, $options);
        return $options;
    }

    /**
     * Substitute whole property values only. Keep route parameters and Twig expressions untouched.
     * @param ComponentBase $component 
     * @param array $options 
     * @return void 
     */
    static public function bind(ComponentBase $component, array $options): void
    {
        $properties = $component->getProperties();
        array_walk_recursive($properties, static function (mixed &$value) use ($options): void {
            if (is_string($value) && preg_match('/^\s*{{\s*theme\.([\w-]+)\s*}}\s*$/D', $value, $matches)) {
                $value = $options[$matches[1]] ?? null;
            }
        });
        foreach ($properties as $key => $value) {
            if ($value !== $component->property($key)) {
                $component->setProperty($key, $value);
            }
        }
    }
}

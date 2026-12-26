<?php declare(strict_types=1);

namespace RatMD\Laika\Support;

use Illuminate\Support\Traits\Macroable;

class PHP
{
    use Macroable;

    /**
     * List public methods excluding inherited names.
     * @param string $class
     * @return string[]
     */
    static public function getDirectPublicClassMethods(string $class): array
    {
        static $cache = [];
        if (!isset($cache[$class])) {
            $parent = get_parent_class($class);
            $own = get_class_methods($class);
            if ($parent) {
                $own = array_values(array_diff($own, get_class_methods($parent)));
            }
            sort($own);
            $cache[$class] = $own;
        }
        return $cache[$class];
    }
}

<?php declare(strict_types=1);

namespace RatMD\Laika\Support;

use Illuminate\Contracts\Support\Arrayable;
use October\Rain\Support\Arr;
use RatMD\Laika\Classes\Context;
use RatMD\Laika\Contracts\PartialArrayable;
use RatMD\Laika\Enums\PayloadMode;

class Entry
{
    /**
     * Represents a single payload entry.
     * @param string $key
     * @param PayloadMode $mode
     * @param mixed $resolver
     * @param null|bool|callable(Context, Payload):bool $condition
     */
    public function __construct(
        public readonly string $key,
        public readonly PayloadMode $mode,
        public readonly mixed $resolver,
        public readonly mixed $condition = null,
    ) {}

    /**
     * Determine whether this entry should be included in the payload.
     * @return bool
     */
    public function include(): bool
    {
        if ($this->condition === null) {
            return true;
        }

        if (is_bool($this->condition)) {
            return $this->condition;
        }

        if (is_callable($this->condition)) {
            $result = app()->call($this->condition);
            return (bool) $result;
        } else {
            return true;
        }
    }

    /**
     * Normalize a resolved value for JSON serialization.
     * @param array $only
     * @return mixed
     */
    public function resolve(?array $only = null): mixed
    {
        $value = $this->resolver;

        if (is_callable($this->resolver)) {
            $value = app()->call($this->resolver, [
                'only' => $only,
            ]);
        }

        return $this->normalize($value, $only);
    }

    /**
     * Normalize the payload entry value.
     * @param mixed $value
     * @param array|null $only
     * @return mixed
     */
    private function normalize(mixed $value, ?array $only = null): mixed
    {
        if ($value instanceof PartialArrayable) {
            return $value->toArray($only);
        }

        if ($value instanceof Arrayable) {
            $arr = $value->toArray();
            return $only ? $this->projectArray($arr, $only) : $arr;
        }

        if (is_array($value)) {
            return $only ? $this->projectArray($value, $only) : $value;
        }

        return $value;
    }

    /**
     * Select nested values by their requested paths.
     * @param array $data
     * @param string[] $paths
     * @return array
     */
    protected function projectArray(array $data, array $paths): array
    {
        $out = [];
        foreach ($paths as $p) {
            $val = Arr::get($data, $p, null);
            if (Arr::has($data, $p)) {
                Arr::set($out, $p, $val);
            }
        }
        return $out;
    }
}

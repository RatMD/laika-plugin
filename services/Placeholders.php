<?php declare(strict_types=1);

namespace RatMD\Laika\Services;

use Illuminate\Contracts\Support\Arrayable;

class Placeholders implements Arrayable
{
    /**
     * Rendered content indexed by placeholder name.
     * @var array<string, string>
     */
    protected array $entries = [];

    /**
     * Initialize the placeholder collection.
     */
    public function __construct()
    { }

    /**
     * Return placeholder content indexed by name.
     * @return array
     */
    public function toArray()
    {
        return $this->entries;
    }

    /**
     * Assign content to a named placeholder.
     * @param string $name
     * @param string $content
     * @return static
     */
    public function set(string $name, string $content)
    {
        $this->entries[$name] = $content;
        return $this;
    }

    /**
     * Remove a named placeholder.
     * @param string $name
     * @return $this
     */
    public function forget(string $name)
    {
        unset($this->entries[$name]);
        return $this;
    }
}

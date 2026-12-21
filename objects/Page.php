<?php declare(strict_types=1);

namespace RatMD\Laika\Objects;

use RatMD\Laika\Classes\VueCompoundObject;

/**
 * Represents a Vue page stored under resources/pages.
 */
class Page extends VueCompoundObject
{
    /**
     * The container name associated with the model.
     * @var string
     */
    protected $dirName = 'resources/pages';
}

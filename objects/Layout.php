<?php declare(strict_types=1);

namespace RatMD\Laika\Objects;

use RatMD\Laika\Classes\VueCompoundObject;

/**
 * Represents a Vue layout stored in the theme's resources/layouts directory.
 */
class Layout extends VueCompoundObject
{
    /**
     * The container name associated with the model.
     * @var string
     */
    protected $dirName = 'resources/layouts';
}

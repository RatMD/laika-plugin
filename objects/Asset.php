<?php declare(strict_types=1);

namespace RatMD\Laika\Objects;

use Cms\Classes\Asset as BaseAsset;

/**
 * Represents an editable theme asset under resources/assets.
 */
class Asset extends BaseAsset
{
    /**
     * The container name associated with the model.
     * @var string
     */
    protected $dirName = 'resources/assets';
}

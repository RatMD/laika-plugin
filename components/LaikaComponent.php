<?php declare(strict_types=1);

namespace RatMD\Laika\Components;

use Block;
use Cms\Classes\ComponentBase;
use RatMD\Laika\Services\Placeholders;
use RatMD\Laika\Services\Shared;

/**
 * Configure Laika Component
 */
class LaikaComponent extends ComponentBase
{

    /**
     * Describe the LAIKA component in the CMS editor.
     * @return array
     */
    public function componentDetails()
    {
        return [
            'name'          => "Laika",
            'description'   => "Set layout or page specific LAIKA configuration values."
        ];
    }


    /**
     * Return the component settings exposed by the inspector.
     * @return array
     */
    public function defineProperties(): array
    {
        return [
            'noCache' => [
                'title' => 'Disable HTTP caching',
                'description' => 'Send private, no-store for this page or all pages using this layout.',
                'type' => 'checkbox',
                'default' => false,
            ],
        ];
    }

    /**
     * Register shared values and placeholders from component settings.
     * @return void
     */
    public function init()
    {
        $shared = $this->property('shared');
        if (!empty($shared) && is_array($shared)) {
            /** @var Shared $bucket */
            $bucket = app(Shared::class);
            foreach ($shared AS $key => $val) {
                $bucket->share($key, $val);
            }
        }

        $placeholders = $this->property('placeholder');
        if (!empty($placeholders) && is_array($placeholders)) {
            /** @var Placeholders $bucket */
            $bucket = app(Placeholders::class);
            foreach($placeholders AS $name => $defaultValue) {
                $bucket->set($name, Block::get($name) ?? $defaultValue);
            }
        }
    }
}

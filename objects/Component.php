<?php declare(strict_types=1);

namespace RatMD\Laika\Objects;

use Cms\Traits\ParsableAttributes;
use RatMD\Laika\Classes\VueCompoundObject;
use RatMD\Laika\Support\SFC;

class Component extends VueCompoundObject
{
    use ParsableAttributes;

    /**
     * The container name associated with the model.
     * @var string
     */
    protected $dirName = 'resources/components';

    /**
     * Models that support code and settings sections (SFC is using a custom implementation for this).
     * @var bool
     */
    protected $isCompoundObject = false;

    /**
     * Supported file extensions.
     * @var array
     */
    protected $allowedExtensions = [
        'js',
        'jsx',
        'ts',
        'tsx',
        'vue',
    ];

    /**
     * The attributes that are mass assignable.
     * @var array
     */
    protected $fillable = [
        '_vueSource',
        'description',
        'content',
        'markup',
        'setup',
        'style',
        'settings',
    ];

    /**
     * The attributes that support using parsed variables.
     * @var array
     */
    protected $parsable = [];

    /**
     * Extract Vue sections after loading a component.
     * @return void
     */
    public function afterFetch()
    {
        parent::afterFetch();

        if ($this->isVue()) {
            $this->hydrateContent();
            $this->setAttribute('_vueSource', (string) $this->content);
        }
    }

    /**
     * Compile Vue sections before saving a component.
     * @return void
     */
    public function beforeSave()
    {
        parent::beforeSave();

        if ($this->isVue()) {
            $document = app()->runningInBackend() ? request()->input('documentData', []) : [];
            $source = (string) ($document['_vueSource'] ?? $this->getOriginal('content', ''));
            $original = SFC::hydrate($source);
            $fields = array_intersect_key($document, array_flip(['markup', 'setup', 'style', 'code', '_twigHead', '_october']));
            $this->attributes['content'] = !empty($document['_vueExact'])
                ? SFC::checkedSource($source, (string) ($fields['code'] ?? ''), (string) ($fields['_twigHead'] ?? ''))
                : SFC::compile($fields + $this->attributes + $original, $source, $original);
        }
    }


    /**
     * Leave component validation rules unchanged.
     * @return void
     */
    public function beforeValidate()
    {
    }
}

<?php declare(strict_types=1);

namespace RatMD\Laika\Concerns;

use Cms\Classes\CmsCompoundObject;
use Cms\Classes\ComponentBase;
use Cms\Components\Resources;
use RatMD\Laika\Support\SFC;
use Tailor\Components\CollectionComponent;
use Tailor\Components\GlobalComponent;
use Tailor\Components\SectionComponent;

/** 
 * Extend October components and CMS templates for Laika pages. 
 */
trait LaikaExtendComponents
{
    /**
     * Capture component state during page and AJAX execution.
     * @param ComponentBase $component
     * @return void
     */
    private function extendComponentBase(ComponentBase $component): void
    {
        $component->addDynamicProperty('__hasRunLifeCycle', false);
        $component->bindEvent('component.run', static function () use ($component): void {
            $component->__hasRunLifeCycle = true;
        });

        // Native Tailor variables are read directly, never through page variable snapshots.
        if ($component instanceof SectionComponent || $component instanceof CollectionComponent ||
            $component instanceof GlobalComponent || $component instanceof Resources) {
            return;
        }

        $vars = \Closure::bind(function (): array {
            return $this->page?->vars ?? [];
        }, $component, ComponentBase::class);

        $before = $props = [];
        $snapshot = static function () use ($vars, &$before): void {
            $before = $vars();
        };
        $collect = static function () use ($vars, &$before, &$props): void {
            foreach ($vars() as $key => $value) {
                if (!array_key_exists($key, $before) || $before[$key] !== $value) {
                    $props[$key] = $value;
                }
            }
            $before = [];
        };

        $component->bindEvent('component.beforeRun', $snapshot);
        $component->bindEvent('component.run', $collect);
        $component->bindEvent('component.beforeRunAjaxHandler', $snapshot);
        $component->bindEvent('component.runAjaxHandler', $collect);
        $component->addDynamicMethod('getPageVars', static function () use (&$props): array {
            return $props;
        });
    }

    /**
     * Enable Vue file loading and saving on CMS templates.
     * @param CmsCompoundObject $model
     * @return void
     */
    private function extendCmsCompoundObjects(CmsCompoundObject $model): void
    {
        $model->addFillable([
            '_october',
            'setup',
            'style',
        ]);
        $model->addPurgeable([
            '_indent_php',
            '_indent_script',
            '_indent_style',
            '_indent_template',
            '_october',
            'setup',
            'style',
        ]);

        (function (): void {
            /** @var CmsCompoundObject $this */
            if (!in_array('vue', $this->allowedExtensions, true)) {
                $this->allowedExtensions[] = 'vue';
            }
        })->call($model);

        $model->addDynamicMethod('isVue', function () use ($model): bool {
            return str_ends_with((string) ($model->attributes['fileName'] ?? ''), '.vue');
        });

        $model->addDynamicMethod('hydrateContent', function () use ($model): void {
            $model->attributes = array_merge(
                $model->attributes,
                SFC::hydrate($model->attributes['content'] ?? '')
            );
        });

        $model->addDynamicMethod('compileContent', function () use ($model): void {
            $model->attributes['content'] = SFC::compile($model->attributes);
        });

        $model->bindEvent('model.afterFetch', function () use ($model): void {
            if ($model->isVue()) {
                $this->loadVueTemplate($model);
            }
        });

        $model->bindEvent('model.beforeSave', function () use ($model): void {
            if ($model->isVue()) {
                $this->prepareVueTemplateForSave($model);
            }
        });
    }

    /**
     * Hydrate the Vue sections and expose the <october> configuration to the CMS.
     * @param CmsCompoundObject $model 
     * @return void 
     */
    private function loadVueTemplate(CmsCompoundObject $model): void
    {
        (function (): void {
            /** @var CmsCompoundObject $this */
            $this->defaultExtension = 'vue';
        })->call($model);

        $model->hydrateContent();
        $ini = $model->getAttribute('_october') ?? [];
        if (!is_array($ini)) {
            return;
        }

        $components = [];
        foreach ($ini as $key => $value) {
            if ($key === 'settings') {
                continue;
            }

            // Keep page resources separate until October merges them with the layout.
            if ($key === 'resources' && is_array($value)) {
                foreach (['css', 'js'] as $asset) {
                    if (array_key_exists($asset, $value)) {
                        $value['_' . $asset] = $value[$asset];
                        unset($value[$asset]);
                    }
                }
            }

            $model->setAttribute($key, $value);
            if (is_array($value)) {
                $components[$key] = $value;
            }
        }

        $model->settings['components'] = $components;
    }

    /**
     * Merge editor changes and compile a single Vue file before October writes the template.
     * @param CmsCompoundObject $model 
     * @return void 
     */
    private function prepareVueTemplateForSave(CmsCompoundObject $model): void
    {
        $documentData = request()->input('documentData', []);
        if (!is_array($documentData)) {
            $documentData = [];
        }

        foreach (['setup', 'style'] as $field) {
            if (array_key_exists($field, $documentData)) {
                $model->setAttribute($field, (string) $documentData[$field]);
            }
        }

        $october = $documentData['_october'] ?? $model->getAttribute('_october') ?? [];
        if (!is_array($october)) {
            $october = [];
        }

        if (array_key_exists('components', $documentData)) {
            foreach ($october as $key => $value) {
                if ($key !== 'resources' && is_array($value)) {
                    unset($october[$key]);
                }
            }
        }

        $model->setAttribute('_october', array_replace($october, $model->getSettingsAttribute()));
        $model->compileContent();

        (function (): void {
            /** @var CmsCompoundObject $this */
            $this->isCompoundObject = false;
        })->call($model);
    }
}

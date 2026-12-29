<?php declare(strict_types=1);

namespace RatMD\Laika;

use Cms\Classes\CmsController;
use Cms\Classes\ComponentBase;
use Cms\Classes\Layout as CmsLayout;
use Cms\Classes\Page as CmsPage;
use Cms\Classes\Partial as CmsPartial;
use Cms\Classes\Theme as CmsTheme;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Facades\Config;
use October\Rain\Events\PriorityDispatcher;
use October\Rain\Support\Facades\Event;
use RatMD\Laika\Classes\LaikaFactory;
use RatMD\Laika\Components\LaikaComponent;
use RatMD\Laika\Concerns\LaikaEventListeners;
use RatMD\Laika\Concerns\LaikaExtendComponents;
use RatMD\Laika\Http\Middleware\LaikaTokenMiddleware;
use RatMD\Laika\Payload\ComponentsValue;
use RatMD\Laika\Payload\OctoberValue;
use RatMD\Laika\Payload\PageValue;
use RatMD\Laika\Payload\SharedValue;
use RatMD\Laika\Payload\SiteValue;
use RatMD\Laika\Payload\ThemeValue;
use RatMD\Laika\Payload\TokenValue;
use RatMD\Laika\Payload\VersionValue;
use RatMD\Laika\Services\Context;
use RatMD\Laika\Services\ContextResolver;
use RatMD\Laika\Services\Head;
use RatMD\Laika\Services\Payload;
use RatMD\Laika\Services\Placeholders;
use RatMD\Laika\Services\Shared;
use System\Classes\PluginBase;

/**
 * Plugin Information File
 * @link https://docs.octobercms.com/3.x/extend/system/plugins.html
 */
class Plugin extends PluginBase
{
    use LaikaEventListeners;
    use LaikaExtendComponents;

    /**
     * Required plugin dependencies.
     * @var array
     */
    public $require = [ ];

    /**
     * Describe the LAIKA plugin in the October backend.
     * @return array
     */
    public function pluginDetails()
    {
        return [
            'name'          => 'Laika by rat.md',
            'description'   => 'ratmd.laika::lang.plugin.description',
            'author'        => 'rat.md',
            'icon'          => 'icon-paw'
        ];
    }

    /**
     * Register theme asset types and LAIKA services.
     * @return void
     */
    public function register()
    {
        $editableAssetTypes = (array) Config::get(
            'cms.editable_asset_types',
            ['css', 'js', 'less', 'sass', 'scss']
        );
        Config::set('cms.editable_asset_types', array_values(array_unique(array_merge(
            $editableAssetTypes,
            ['htm', 'json', 'jsx', 'ts', 'tsx', 'vue']
        ))));

        $this->app->singleton(ContextResolver::class);
        $this->app->bind(Context::class, function ($app) {
            return $this->app->make(ContextResolver::class)->get();
        });

        $this->app->singleton(LaikaFactory::class);
        $this->app->singleton(Head::class);
        $this->app->singleton(Payload::class);
        $this->app->singleton(Placeholders::class);
        $this->app->singleton(Shared::class);

        $this->app->singleton(Vite::class, function () {
            $theme = CmsTheme::getActiveTheme();
            if ($theme === null) {
                throw new \LogicException('Unable to configure Vite without an active CMS theme.');
            }

            $buildPath = $theme->getPath() . '/assets/build';
            if (!is_dir($buildPath) && $theme->hasParentTheme()) {
                $parentTheme = $theme->getParentTheme();
                $parentBuildPath = $parentTheme?->getPath() . '/assets/build';

                if ($parentTheme !== null && is_dir($parentBuildPath)) {
                    $theme = $parentTheme;
                }
            }

            $dirName = $theme->getDirName();

            $vite = new Vite;
            $vite->useManifestFilename('.vite/manifest.json');
            $vite->useBuildDirectory("themes/{$dirName}/assets/build");
            $vite->useHotFile(themes_path("{$dirName}/assets/.hot"));
            return $vite;
        });
    }

    /**
     * Connect LAIKA to the CMS lifecycle, editor and Twig.
     * @return void
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/config/build.php' => config_path('ratmd/laika/build.php'),
            ], 'ratmd-laika-config');
        }

        /** @var Payload $payload */
        $payload = app(Payload::class);
        $payload->register('version', VersionValue::class);
        $payload->register('token', TokenValue::class);
        $payload->register('components', ComponentsValue::class);
        $payload->register('theme', ThemeValue::class);
        $payload->register('site', SiteValue::class);
        $payload->register('page', PageValue::class);
        $payload->register('october', OctoberValue::class);
        $payload->register('shared', SharedValue::class);

        /** @var Head $head */
        $head = app(Head::class);
        $head->meta(['charset' => 'UTF-8']);
        $head->meta(['http-equiv' => 'X-UA-Compatible', 'content' => 'IE=edge']);
        $head->meta(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1.0, shrink-to-fit=no']);

        // Register Laika Middleware
        CmsController::extend(function($controller) {
            $controller->middleware(LaikaTokenMiddleware::class);
        });

        // Extend Core Classes
        ComponentBase::extend($this->extendComponentBase(...));
        CmsLayout::extend($this->extendCmsCompoundObjects(...));
        CmsPage::extend($this->extendCmsCompoundObjects(...));
        CmsPartial::extend($this->extendCmsCompoundObjects(...));

        Event::listen('backend.page.beforeDisplay', $this->onBackendPageBeforeDisplay(...));
        Event::listen('cms.extendTwig', $this->onCmsExtendTwig(...));
        Event::listen('cms.ajax.beforeRunHandler', $this->onCmsAjaxBeforeRunHandler(...));
        Event::listen('cms.page.initComponents', $this->onCmsPageInitComponents(...));
        Event::listen('cms.page.end', $this->onCmsPageEnd(...));
        Event::listen('cms.page.init', $this->onCmsPageInit(...));
        Event::listen('cms.page.beforeRenderPage', $this->onCmsPageBeforeRenderPage(...));
        Event::listen('cms.page.display', $this->onCmsPageDisplay(...));
        
        // Only expose the complete source in the authenticated CMS editor.
        Event::listen('cms.template.processSettingsAfterLoad', static function (object $extension, object $template): void {
            if ($template instanceof \Cms\Classes\CmsCompoundObject && str_ends_with((string) $template->fileName, '.vue')) {
                $template->addFillable(['_vueSource']);
                $template->addPurgeable(['_vueSource']);
                $template->setAttribute('_vueSource', (string) $template->getAttribute('content'));
            }
        });
        Event::listen('editor.extension.register', $this->onEditorExtensionRegister(...));

        /** @var PriorityDispatcher $dispatcher */
        $dispatcher = Event::getFacadeRoot();
        $dispatcher->listen('cms.pageLookup.resolveItem', $this->onCmsPageLookupResolveItem(...), 100);
    }

    /**
     * Expose the LAIKA component to CMS templates.
     * @return array
     */
    public function registerComponents()
    {
        return [
            LaikaComponent::class => 'laika'
        ];
    }
}

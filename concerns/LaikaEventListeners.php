<?php declare(strict_types=1);

namespace RatMD\Laika\Concerns;

use Backend\Classes\Controller as BackendController;
use Cms\Classes\Controller;
use Cms\Classes\Layout as CmsLayout;
use Cms\Classes\Page as CmsPage;
use Cms\Classes\Partial as CmsPartial;
use Cms\Classes\Theme as CmsTheme;
use Cms\Components\Resources;
use Cms\Models\PageLookupItem;
use Editor\Controllers\Index as EditorController;
use Illuminate\Support\Facades\Request;
use RatMD\Laika\Classes\EditorExtension;
use RatMD\Laika\Components\LaikaComponent;
use RatMD\Laika\Http\Responder;
use RatMD\Laika\Laika;
use RatMD\Laika\Objects\VueLayout;
use RatMD\Laika\Payload\ComponentsValue;
use RatMD\Laika\Services\Context;
use RatMD\Laika\Services\ContextResolver;
use RatMD\Laika\Services\PageHead;
use RatMD\Laika\Services\TailorData;
use RatMD\Laika\Support\ThemeOptions;
use RatMD\Laika\Twig\Extension;
use Symfony\Component\HttpFoundation\Response;
use Tailor\Components\CollectionComponent;
use Tailor\Components\SectionComponent;
use Twig\Environment;

/** 
 * Global CMS, editor and backend callbacks registered by the Laika plugin. 
 */
trait LaikaEventListeners
{
    /**
     * Register the Twig extension that renders the Laika shell and payload.
     * @param Environment $twig 
     * @return void 
     */
    private function onCmsExtendTwig(Environment $twig): void
    {
        $twig->addExtension(new Extension);
    }

    /**
     * Render a partial or content block in the current CMS context. Leave other handlers to October.
     * @param Controller $controller 
     * @param string $handler 
     * @return array{html: string}|null
     */
    private function onCmsAjaxBeforeRunHandler(Controller $controller, string $handler): ?array
    {
        if ($handler === 'onLaikaRenderPartial') {
            $name = trim((string) request()->input('name', ''));
            abort_unless(CmsPartial::validateRequestName($name), 422, 'Invalid partial name.');

            $parameters = request()->input('parameters', []);
            abort_unless(is_array($parameters), 422, 'Invalid partial parameters.');

            return [
                'html' => $controller->renderPartial($name, $parameters),
            ];
        }

        if ($handler === 'onLaikaRenderContent') {
            $name = trim((string) request()->input('name', ''));
            abort_if($name === '' || str_contains($name, '..'), 422, 'Invalid content name.');

            $parameters = request()->input('parameters', []);
            abort_unless(is_array($parameters), 422, 'Invalid content parameters.');

            return [
                'html' => $controller->renderContent($name, $parameters),
            ];
        }

        return null;
    }

    /**
     * Bind public theme options after route resolution and apply the page and layout cache settings.
     * @param Controller $controller 
     * @param CmsPage $page 
     * @param CmsLayout $layout 
     * @return void 
     */
    private function onCmsPageInitComponents(Controller $controller, CmsPage $page, CmsLayout $layout): void
    {
        $options = str_ends_with($page->fileName, '.vue') ? ThemeOptions::values($controller->getTheme()) : null;

        foreach ([$layout, $page] as $template) {
            foreach ($template->components as $component) {
                if ($options !== null) {
                    ThemeOptions::bind($component, $options);
                }
                if ($component instanceof LaikaComponent) {
                    Laika::noCache(filter_var($component->property('noCache'), \FILTER_VALIDATE_BOOLEAN));
                }
            }
        }
    }

    /**
     * Validate required sections and strict pagination before rendering the requested head or payload.
     * @param Controller $controller 
     * @return void 
     */
    private function onCmsPageEnd(Controller $controller): void
    {
        if (!str_ends_with($controller->getPage()->fileName, '.vue')) {
            return;
        }

        foreach ([$controller->vars['this']['layout'], $controller->getPage()] as $template) {
            foreach ($template->components as $component) {
                if ($component instanceof Resources) {
                    app(ComponentsValue::class)->applyResources($component);
                }
                if ($component instanceof SectionComponent && filter_var($component->property('required'), \FILTER_VALIDATE_BOOLEAN)) {
                    TailorData::section($component);
                }
                if ($component instanceof CollectionComponent
                    && filter_var($component->property('strictPagination'), \FILTER_VALIDATE_BOOLEAN)
                    && (int) ($component->property('pageNumber') ?: request()->query('page', 1)) > 1) {
                    TailorData::collection($component);
                }
            }
        }

        if (Laika::needs('page.title') || Laika::needs('page.head')) {
            app(PageHead::class)->apply($controller);
        }
    }

    /**
     * Capture the original layout before selecting the Vue shell or the navigation placeholder.
     * @param Controller $controller 
     * @param string $url 
     * @param null|CmsPage $page 
     * @return void 
     */
    private function onCmsPageInit(Controller $controller, string $url, ?CmsPage $page = null): void
    {
        app(ContextResolver::class)->set(Context::createFromController($controller, $page));

        \Closure::bind(
            function () use ($controller): void {
                /** @var mixed $this */
                if (str_ends_with($this->page->fileName, '.vue')) {
                    if (Request::header('X-Laika', '0') != '1') {
                        $this->layout = VueLayout::resolve($controller->getTheme());
                    } else {
                        $this->layout->markup = "<div></div>";
                    }
                    $this->page->content = '';
                }
            },
            $controller,
            Controller::class
        )->call($controller);
    }

    /**
     * Return a non-empty placeholder for Vue pages so October skips its default rendering.
     * @param Controller $controller 
     * @param CmsPage $page 
     * @return null|string 
     */
    private function onCmsPageBeforeRenderPage(Controller $controller, CmsPage $page): ?string
    {
        return str_ends_with($page->fileName, '.vue') ? ' ' : null;
    }

    /**
     * Return a Laika navigation response or let October finish the original request.
     * @param Controller $controller 
     * @param string $url 
     * @param CmsPage $page 
     * @param mixed $result 
     * @return null|Response 
     */
    private function onCmsPageDisplay(Controller $controller, string $url, CmsPage $page, mixed $result): ?Response
    {
        return app(Responder::class)->respond($controller, $page, $url, $result);
    }

    /**
     * Resolve Vue file extensions before October and Tailor process page links.
     * @param string $type 
     * @param PageLookupItem $item 
     * @param string $currentUrl 
     * @param CmsTheme $theme 
     * @return void 
     */
    private function onCmsPageLookupResolveItem(string $type, PageLookupItem $item, string $currentUrl, CmsTheme $theme): void
    {
        $field = $type === 'cms-page' ? 'reference' : 'cms_page';
        $reference = $item->{$field};
        if (!$reference || str_contains($reference, '.')) {
            return;
        }

        foreach (CmsPage::listInTheme($theme, true) as $page) {
            if (strcasecmp($page->getBaseFileName(), $reference) === 0) {
                if (str_ends_with($page->getFileName(), '.vue')) {
                    $item->{$field} = $page->getFileName();
                }
                return;
            }
        }
    }

    /**
     * Register Vue templates with the October editor.
     * @return string 
     */
    private function onEditorExtensionRegister(): string
    {
        return EditorExtension::class;
    }

    /**
     * Load the Laika file icons only on the editor screen.
     * @param BackendController $controller 
     * @param string $action 
     * @param array $params 
     * @return void 
     */
    private function onBackendPageBeforeDisplay(BackendController $controller, string $action, array $params): void
    {
        if ($controller instanceof EditorController) {
            $version = filemtime(__DIR__ . '/../assets/css/laika.editor.icons.css');
            $controller->addCss('/plugins/ratmd/laika/assets/css/laika.editor.icons.css?v=' . $version);
        }
    }
}

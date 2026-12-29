<?php declare(strict_types=1);

namespace RatMD\Laika\Services;

use Cms\Classes\Controller;
use Cms\Classes\Page;
use Dom\HTMLDocument;
use RatMD\Laika\Laika;
use RatMD\Laika\Support\ThemeOptions;
use Tailor\Components\SectionComponent;
use Twig\Environment;

/** 
 * Resolve trusted template declarations after October has run the page components. 
 */
final class PageHead
{
    /**
     * Create a new instance.
     * @param Head $head 
     * @return void 
     */
    public function __construct(private readonly Head $head)
    {
    }

    /**
     * Apply layout defaults first, then page overrides, before the HTML shell renders.
     * @param Controller $controller 
     * @return void 
     */
    public function apply(Controller $controller): void
    {
        $page = $controller->getPage();
        $templates = [$controller->vars['this']['layout'], $page];
        $includeHead = Laika::needs('page.head');
        $twig = $controller->getTwig();
        foreach ($templates as $template) {
            $ini = $template->getAttribute('_october') ?? [];
            $block = (string) $template->getAttribute('_twigHead');
            $fields = [];
            if ($template === $page) {
                foreach (['title', 'meta_title', 'meta_description'] as $name) {
                    $value = $ini[$name] ?? '';
                    // Never execute Twig supplied by a record or a runtime title override.
                    if (is_string($value) && str_contains($value, '{{') && $page->$name === $value) {
                        $fields[$name] = $value;
                    }
                }
            }

            $tags = $includeHead ? $this->tags($ini) : [];
            if (!$fields && !$tags && $block === '') {
                continue;
            }

            $sources = [$block, ...array_values($fields), ...array_column($tags, 'value')];
            $vars = $this->variables($controller, $templates, implode("\n", $sources));
            foreach ($fields as $name => $value) {
                $page->$name = $this->resolve($twig, $value, $vars);
            }
            foreach ($tags as ['attribute' => $attribute, 'name' => $name, 'value' => $value]) {
                $content = $this->resolve($twig, $value, $vars);
                if ($content !== '') {
                    $this->head->meta([$attribute => $name, 'content' => $content]);
                }
            }
            if ($block !== '') {
                $html = $twig->createTemplate("{% autoescape 'html' %}".$block.'{% endautoescape %}')->render($vars);
                $this->register($html, $page, $includeHead);
            }
        }
    }

    /**
     * Read declarations from the template, before October substitutes request parameters.
     * @param array $ini 
     * @return array 
     */
    private function tags(array $ini): array
    {
        $tags = [];
        foreach ($ini as $alias => $config) {
            if (!is_array($config) || explode(' ', $alias)[0] !== 'laika') {
                continue;
            }
            foreach (['meta' => 'name', 'property' => 'property'] as $group => $attribute) {
                foreach ((array) ($config[$group] ?? []) as $name => $value) {
                    if (is_string($name) && is_scalar($value)) {
                        $tags[] = ['attribute' => $attribute, 'name' => $name, 'value' => (string) $value];
                    }
                }
            }
        }
        return $tags;
    }

    /**
     * Reuse referenced section records without loading unrelated collections on partial requests.
     * @param Controller $controller 
     * @param array $templates 
     * @param string $source 
     * @return array 
     */
    private function variables(Controller $controller, array $templates, string $source): array
    {
        $vars = $controller->vars;
        $vars['theme'] = ThemeOptions::values($controller->getTheme());
        foreach ($templates as $template) {
            foreach ($template->components as $alias => $component) {
                if ($component instanceof SectionComponent && preg_match('/\b'.preg_quote($alias, '/').'\b/', $source)) {
                    $vars[$alias] = TailorData::section($component);
                }
            }
        }
        return $vars;
    }

    /**
     * Keep scalar values unescaped until the shell or Head serialises them.
     * @param Environment $twig 
     * @param string $value 
     * @param array $vars 
     * @return string 
     */
    private function resolve(Environment $twig, string $value, array $vars): string
    {
        if (!str_contains($value, '{{')) {
            return $value;
        }

        return trim($twig->createTemplate('{% autoescape false %}'.$value.'{% endautoescape %}')->render($vars));
    }

    /**
     * Only register recognised head elements and inert, valid JSON-LD.
     * @param string $html 
     * @param Page $page 
     * @param bool $includeHead 
     * @return void 
     */
    private function register(string $html, \Cms\Classes\Page $page, bool $includeHead): void
    {
        $document = HTMLDocument::createFromString('<!doctype html><html><head>'.$html.'</head></html>', LIBXML_NOERROR, 'UTF-8');
        foreach ($document->head->childNodes as $node) {
            if (!$node instanceof \Dom\Element) {
                continue;
            }
            if (!$includeHead && $node->localName !== 'title') {
                continue;
            }
            $attrs = [];
            foreach ($node->attributes as $attr) {
                $attrs[$attr->name] = $attr->value;
            }

            switch ($node->localName) {
                case 'title':
                    $page->title = trim($node->textContent);
                    break;
                case 'meta':
                    $this->head->meta($attrs);
                    break;
                case 'link':
                    $this->head->link($attrs);
                    break;
                case 'script':
                    if (($attrs['type'] ?? '') === 'application/ld+json' && json_validate($node->textContent)) {
                        $this->head->inlineScript($attrs, $node->textContent);
                    }
                    break;
            }
        }
    }
}

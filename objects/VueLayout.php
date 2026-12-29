<?php declare(strict_types=1);

namespace RatMD\Laika\Objects;

use Cms\Classes\Layout as CmsLayout;
use Cms\Classes\Theme as CmsTheme;

/**
 * Provides the HTML shell for CMS pages rendered by Vue.
 */
class VueLayout extends CmsLayout
{
    /**
     * Prefer both local layout names before October looks in the parent theme.
     * @param CmsTheme $theme 
     * @return CmsLayout 
     */
    public static function resolve(CmsTheme $theme): CmsLayout
    {
        $local = $inherited = [];
        foreach (['vue-layout.htm', 'vue.htm'] as $fileName) {
            if ($theme->useParentAsset('layouts/' . $fileName)) {
                $inherited[] = $fileName;
            } else {
                $local[] = $fileName;
            }
        }

        foreach ([...$local, ...$inherited] as $fileName) {
            $layout = CmsLayout::loadCached($theme, $fileName);
            if ($layout !== null) {
                return $layout;
            }
        }

        return self::createDefaultLayout($theme);
    }

    /**
     * Create the built-in HTML shell when no theme layout is available.
     * @param null|CmsTheme $theme 
     * @return VueLayout 
     */
    public static function createDefaultLayout(?CmsTheme $theme = null): self
    {
        $layout = self::inTheme($theme ?? CmsTheme::getActiveTheme());
        $layout->markup = <<<HTML
<!DOCTYPE html>
<html lang="{{ this.locale }}" class="no-js">
<head>
    <title>{{ this.page.title|e }}</title>
    {% laikaHead %}
    {% vite(['resources/theme.ts']) %}
</head>
<body class="theme-{{ this.theme.id|lower }} layout-{{ this.layout.id|lower }} page-{{ this.page.id|lower }}" data-theme="{{ this.theme.id|lower }}" data-layout="{{ this.layout.id|lower }}" data-page="{{ this.page.id|lower }}">
    {% laika %}
</body>
</html>
HTML;
        $layout->fileName = 'vue-layout.htm';
        return $layout;
    }
}

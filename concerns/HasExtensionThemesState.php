<?php declare(strict_types=1);

namespace RatMD\Laika\Concerns;

use Lang;
use Backend;
use BackendAuth;
use Cms\Classes\Theme;
use Backend\VueComponents\DropdownMenu\ItemDefinition;
use Backend\VueComponents\TreeView\SectionDefinition;

trait HasExtensionThemesState
{
    /**
     * Build the theme selection menu for the CMS section.
     * @param SectionDefinition $section
     * @return void
     */
    private function createCmsSectionThemeMenuItems(SectionDefinition $section)
    {
        $user = BackendAuth::getUser();

        $currentEditTheme = $this->getTheme();
        $currentEditThemeDirName = $currentEditTheme ? $currentEditTheme->getDirName() : null;

        $themeMenuItem = new ItemDefinition(ItemDefinition::TYPE_TEXT, Lang::get('cms::lang.editor.edit_theme'), 'cms:edit_theme');
        $themes = Theme::allAvailable();
        $themesFound = false;
        foreach ($themes as $theme) {
            $themesFound = true;
            $themeDir = $theme->getDirName();
            $themeName = $theme->getConfigValue('name') ?: $theme->getDirName();

            $themeMenuItem
                ->addItem(ItemDefinition::TYPE_RADIOBUTTON, $themeName, 'cms:set-edit-theme@'.$themeDir)
                ->setChecked($themeDir == $currentEditThemeDirName);
        }

        if ($user->hasAnyAccess(['cms.themes', 'cms.theme_customize'])) {
            if ($themesFound) {
                $themeMenuItem->addItem(ItemDefinition::TYPE_SEPARATOR);
            }

            $themeMenuItem
                ->addItem(ItemDefinition::TYPE_TEXT, Lang::get('cms::lang.editor.manage_themes'), 'cms:manage-themes')
                ->setLinkHref(Backend::url('cms/themes'))
                ->setLinkTarget('_blank');
        }

        $section->addMenuItemObject($themeMenuItem);
    }
}

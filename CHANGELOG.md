RatMD.Laika / Changelog
=======================

## Version 0.2.1 (Alpha)
- Add: Configure two sidebar widths and the default Vue editor view in About Laika settings.
- Add: Toggle between sidebar widths or reset the sidebar to 400 px in Development Tools.
- Add: Highlight Vue SFC attributes and embedded languages in Vue Source.
- Add: Resolve Laika types and theme Vue imports and track template and CSS v-bind usage in Script.
- Add: Switch between Vue Source and individual sections without saving the draft.
- Add: Open Development Tools for cache clearing, October optimization, theme builds and About Laika.
- Add: Edit server-side Twig in the Head tab of Vue pages and layouts.
- Add: Resolve page titles, meta fields and `[laika]` meta and property maps with Twig.
- Add: Render layout and page `<head lang="twig">` blocks for HTML and Laika navigation.
- Add: Set strictPagination = 1 to return a 404 beyond the last page of a Tailor collection.
- Add: Publish the build configuration to config/ratmd/laika/build.php with `php artisan vendor:publish --tag=ratmd-laika-config`.
- Update: Support October CMS 4.0 and its native AJAX protocol.
- Update: Restrict Build Theme to local and development environments and configure the npm project, script, tools and timeout.
- Update: Highlight Vue templates, Twig, PHP and nested CSS and recognize Vue compiler macros.
- Fix: Preserve omitted head blocks, module scripts and scoped styles when saving in the CMS editor.
- Fix: Keep additional Laika properties when updating existing components in the inspector.
- Fix: Include the Node.js directory in the build process PATH for Windows npm scripts.

## Version 0.2.0 (Alpha)
- Info: Breaking change. Declare lazy accessors with `lazy[]` and nested relations with `relations[]`.
- Info: Tailor defers HTML unless `render = 1`. Components with field lists only return data.
- Add: Register deferred props with `Laika::prop()` and check requested paths with `Laika::needs()`.
- Add: Control caching with `Laika::noCache()` or `[laika]` and check the flag with `Laika::isNoCache()`.
- Add: Bind theme options to page and layout components, including nested `whereParams`.
- Add: Limit Tailor data with `fields` and `relationFields`, including nested, paginated and partial results.
- Add: Return a 404 for missing required Tailor entries.
- Add: Preview scheduled and hidden entries with permission checks and `private, no-store` responses.
- Add: Let inline entries inherit the blueprint's enabled state with `useBlueprintDefault`.
- Add: Test payloads, navigation and Tailor integration with Pest and October CMS.
- Update: Resolve components by alias on full and partial visits. Reuse theme options and component metadata.
- Update: Share Tailor query results between PHP hooks and Vue within each request.
- Update: Use native Tailor pagination and sorting, batch repeater relations and optimise `last` queries.
- Fix: Return compact `only` and `require` paths for lists of any size, including empty lists.
- Fix: Keep deferred props in Twig and apply resources even when the component payload is omitted.
- Fix: Reuse the initialised layout during navigation and handle empty single-record queries.
- Fix: Read defaults, switches and numbers from public fields, tabs and secondary tabs.

## Version 0.1.4 (Alpha)
- Add: Mark Vue routes with a vue flag in october.pages for optional link interception in laika.js.
- Update: Share route metadata between canonical page names and their unique aliases.

## Version 0.1.3 (Alpha)
- Fix: Allow Composer Installers 2.x alongside 1.x.

## Version 0.1.2 (Alpha)
- Add: Support `layouts/vue-layout.htm` and `layouts/vue.htm` with parent theme and built-in fallbacks.
- Update: Type the October priority dispatcher for page lookups.
- Update: Surface component exceptions in non-production debug mode.
- Fix: Resolve nested Vue pages in CMS menus and Tailor links.
- Fix: Preserve page URLs when translations are unavailable and strip route constraints from client URLs.
- Fix: Parse collection argument lists separately from search input.
- Fix: Add the required Composer installer dependency.
- Fix: Resolve translations using the active October site locale.
- Fix: Resolve links with a secure, request-scoped active site context.

## Version 0.1.1 (Alpha)
- Update: Support `property` attributes on server-managed meta tags.
- Update: Support kebab-case aliases for October page identifiers.
- Fix: Generate translated, site-prefixed page patterns for multisite navigation.
- Fix: Return theme directory names in page payloads.

## Version 0.1.0 (Alpha)
- Info: Initial release.

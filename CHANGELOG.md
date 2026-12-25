RatMD.Laika / Changelog
=======================

## Version 0.1.4 (Alpha)
- Add: Mark Vue routes with a vue flag in october.pages for optional link interception in laika.js.
- Update: Share route metadata between canonical page names and their unique aliases.

## Version 0.1.3 (Alpha)
- Fix: Allow Composer Installers 2.x alongside 1.x.

## Version 0.1.2 (Alpha)
- Add: Support custom Vue HTML shells in `layouts/vue-layout.htm` or `layouts/vue.htm`, with parent theme and built-in fallbacks.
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
- Initial Release

RatMD.Laika - A Vue3 Bridge for OctoberCMS
==========================================

> [!CAUTION]
> This is an experimental OctoberCMS extension and may change at any time. Use it with care and
> expect breaking changes.

**LAIKA** lets you build your entire OctoberCMS theme in Vue while still using everything October
provides, including Components, Partials, Content blocks, and Snippets.

**LAIKA** is a lightweight bridge that lets OctoberCMS breathe the same modern frontend air as a
Vite-powered Vue application. Instead of abandoning October’s native templating ecosystem, **LAIKA**
brings Components, Content Blocks, and Snippets straight into the Vue runtime, where they behave
like first-class citizens.

It provides a familiar Inertia-style workflow, but without forcing you into a full SPA cage.
Server-rendered October content and dynamic Vue components coexist, share data, and actually get
along. **LAIKA** handles hydration, Vite bundling, and HMR so you can iterate instantly without
losing the benefits of October’s CMS layer.

In short: October keeps doing its thing, Vue keeps doing its thing, and **LAIKA** duct-tapes the two
together so you can build modern interfaces without rewriting your entire project by still using
the same OctoberCMS plugins.

Inspired by [Inertia](https://github.com/inertiajs).

## Requirements

- PHP 8.4+
- OctoberCMS 4.2+

## Installation

```sh
php artisan plugin:install RatMD.Laika
```

We highly recommend testing the [LAIKA demonstration theme](https://github.com/ratmd/laika-demo-theme), which
is based on the OctoberCMS demo-theme.

```sh
php artisan theme:install RatMD.Laika
```

## Documentation

The documentation can be found on [docs.laika.works](https://docs.laika.works).

## Copyright & License

Published under the [MIT License](LICENSE.md). \
Copyright © 2026 Sam <sam@rat.md> (https://rat.md)

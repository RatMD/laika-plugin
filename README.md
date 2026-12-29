[![LAIKA Logo](https://raw.githubusercontent.com/RatMD/laika-plugin/master/.github/logo.png)](https://laika.works)

RatMD.Laika - A Vue3 Bridge for OctoberCMS
==========================================

**Laika** lets you pair the power of OctoberCMS with the ease of Vue 3. Inspired by Inertia, Laika
brings your two favourites together without the headache of managing two routers.

Next stop, the Moon! ... Or visit [laika.works](https://laika.works/) first for more details.

You're currently looking at **RatMD.Laika** runs on the server. When October matches a URL to a Vue 
page, the plugin reads the page and layout settings, runs the PHP lifecycle methods and prepares the 
data that Vue receives as props.

- [RatMD.Laika](https://github.com/RatMD/laika-plugin) (October CMS plugin) **← You’re here**
- [@rat.md/laika](https://github.com/RatMD/laika.js) (TypeScript library)
- [RatMD.Laika](https://github.com/RatMD/laika-theme) (October CMS demo theme)

> [!CAUTION]
> The Laika project is still experimental. Check the
> [upgrade guides](https://laika.works/docs/upgrade-guides) for breaking changes before updating.

## Features

- Define **routes and layouts** in the `<october>` block of a Vue file.
- Write **PHP lifecycle methods and AJAX handlers** alongside the page that uses them.
- Reuse **CMS components, partials and content blocks** in Vue templates.
- Pass **page data** from October to Vue as component props.
- Customise the **HTML document** with `layouts/vue-layout.htm` or `layouts/vue.htm`.
- Render page metadata on the server with `<head lang="twig">`.

## Requirements

- PHP 8.4+
- October CMS 4.0+ (4.4+ recommended)
- A Vue `^3.5.0` theme with `@rat.md/laika` 0.2.2 for RatMD.Laika 0.2.1
- Node.js 24+ with npm to build the theme

## Installation

From the root of your October CMS project, install the plugin:

```sh
php artisan plugin:install RatMD.Laika
```

For an existing Vue 3 theme, install [laika.js](https://github.com/RatMD/laika.js#installation)
in the theme directory. For a working example, see the
[demo theme](https://github.com/RatMD/laika-theme#installation).

## Usage

In a theme configured with laika.js, create `pages/Hello.vue`:

```vue
<october>
title = "Hello"
url = "/hello"
</october>

<php>
function onStart(): void
{
    $this['greeting'] = 'Hello from October!';
}
</php>

<template>
    <h1>{{ greeting }}</h1>
</template>

<script lang="ts" setup>
defineProps<{ greeting: string }>();
</script>
```

October runs `onStart()` on the server. Declare `greeting` as a prop to use it in the Vue template.

## Testing

Run the suite from your October CMS project root with Pest 4 and SQLite enabled. The tests use a 
small fixture theme and an in-memory database.

```sh
php artisan plugin:test RatMD.Laika
```

## Documentation

See [Installation](https://laika.works/docs/backend/getting-started),
[Create your first theme](https://laika.works/docs/first-theme) and the 
[Backend Editor](https://laika.works/docs/backend-editor).

## Copyright & License

Published under the [MIT License](LICENSE.md). \
Copyright © 2026 Sam <sam@rat.md> (https://rat.md)

Inspired by [Inertia](https://github.com/inertiajs).

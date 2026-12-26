[![LAIKA Logo](./.github/logo.png)](https://laika.works)

RatMD.Laika - A Vue3 Bridge for OctoberCMS
==========================================

**LAIKA** lets you write October CMS pages, layouts and partials as Vue 3 single-file components.
October handles the request, runs your PHP and prepares the page data. [laika.js](https://github.com/RatMD/laika.js)
passes that data to Vue in the browser.

Visit [laika.works](laika.works) for more details.

- [RatMD.Laika](https://github.com/RatMD/laika-plugin) (OctoberCMS Plugin) 
- [@rat.md/laika](https://github.com/RatMD/laika.js) (TypeScript library) 
- [RatMD.Laika](https://github.com/RatMD/laika-theme) (OctoberCMS Demo Template) 

> [!CAUTION]
> The Laika project is still experimental. Check for breaking changes before upgrading.

## Features

- Define **routes and layouts** in the `<october>` block of a Vue file.
- Write **PHP lifecycle methods and AJAX handlers** alongside the page that uses them.
- Reuse **CMS components, partials and content blocks** in Vue templates.
- Pass **page data** from October to Vue as component props.
- Customise the **HTML document** with `layouts/vue-layout.htm` or `layouts/vue.htm`.

## Requirements

- PHP 8.4+
- October CMS 4.2+ (Recommended: 4.4+)
- A Vue 3 theme built with `@rat.md/laika`

## Installation

From the root of your October CMS project, install the plugin:

```sh
php artisan plugin:install RatMD.Laika
```

For an existing Vue 3 theme, install [laika.js](https://github.com/RatMD/laika.js#installation)
in the theme directory. To try a working example, use the [demo theme](https://github.com/RatMD/laika-demo-theme#installation).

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

October runs `onStart()` on the server. Declare `greeting` as a Vue prop so the template can read it.

## Testing

Run the suite from your October CMS project root with Pest 4 and SQLite enabled. The tests use a 
small fixture theme and an in-memory database.

```sh
php artisan plugin:test RatMD.Laika
```

## Documentation

See [Installing Laika](https://laika.works/docs/backend/getting-started) or [Create your first theme](https://laika.works/docs/first-theme).

## Copyright & License

Published under the [MIT License](LICENSE.md). \
Copyright © 2026 Sam <sam@rat.md> (https://rat.md)

Inspired by [Inertia](https://github.com/inertiajs).

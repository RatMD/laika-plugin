# Getting started with Laika

[Full documentation](https://laika.works/docs) · [Project website](https://laika.works/) ·
[Live demo](https://demo.laika.works/)

Welcome aboard!

If you're familiar with October CMS and Vue, you already know most of what you need to get started
with Laika.

This guide will walk you through installing Laika, exploring the demonstration theme and building
your first Vue-powered October CMS website. By the end, you'll have a working theme with a shared
layout, a PHP lifecycle method, reactive Vue data and a rather enthusiastic orbit counter.

Every space programme has to start somewhere.

Start with the [live demo](https://demo.laika.works/) to see the result, or follow
[Create your first theme](https://laika.works/docs/first-theme) alongside the Orbit example below.
Already using Laika? [Choose your upgrade guide](https://laika.works/docs/upgrade-guides) before
updating the plugin or your theme.

## Understanding Laika

Laika consists of two packages that work together to connect October CMS with Vue 3.

- **[RatMD.Laika](https://octobercms.com/plugin/ratmd-laika)**
  ([GitHub](https://github.com/RatMD/laika-plugin)) processes Vue files, runs PHP and CMS
  components, and prepares page data.
- **[@rat.md/laika](https://www.npmjs.com/package/@rat.md/laika)**
  ([GitHub](https://github.com/RatMD/laika.js)) resolves pages and layouts, renders Vue and handles
  navigation.

Install the plugin once per October CMS installation and the JavaScript library in each
Laika-powered theme.

October CMS remains responsible for your routes, content, database and backend logic. Vue takes care
of rendering your interface and making things pleasantly interactive.

There's no separate API or dedicated Node.js server required.

## Requirements

Before we begin, make sure your development environment meets the following requirements.

### Server

- PHP 8.4+ (w/ Composer v2)
- October CMS 4.2+ for this guide. RatMD.Laika 0.2.1 also supports October CMS 4.0 and 4.1.

### Frontend

- Vue `^3.5.0` and `@rat.md/laika` `^0.2.2` for RatMD.Laika 0.2.1
- Node.js 22.12+ or 24 LTS with npm for the Vite 7 setup below

Node.js is required during development and when building your frontend assets. Your production
website can run on a regular October CMS hosting environment using pre-built assets.

> **A small heads-up:** Laika is currently an experimental release. Some APIs may change as the
> project evolves. Please test upgrades in a development environment before deploying them to
> production.

## Install the plugin

If you've already installed Laika through the October CMS Marketplace, simply check that
**RatMD.Laika** is enabled in your backend.

Otherwise, open a terminal in your October CMS project root and run the following command.

```bash
php artisan plugin:install RatMD.Laika
```

Once installed, Laika extends October CMS with support for Vue Single-File Components, dedicated
configuration blocks and the server-side functionality required by the JavaScript library.

Already have a Vue theme? In the folder containing its `package.json`, run
`npm install "vue@^3.5.0" "@rat.md/laika@^0.2.2"`. Register `laika()` before `vue()` in Vite, then
connect your pages and layouts with `createLaikaApp()`.

- [Plugin installation and requirements](https://laika.works/docs/backend/getting-started)
- [JavaScript application setup](https://laika.works/docs/frontend/getting-started)

## Edit Vue files in October CMS

The [Backend Editor](https://laika.works/docs/backend-editor) lets you work on one section at a time
or switch to **Vue Source** to see the whole file. You can switch views without saving your draft.
Pages and layouts also have a **Head** tab for metadata.

If you prefer the **Build Theme** button, add a build script in your theme directory if you don’t
already have one, using `npm pkg set scripts.build="vite build"`. In RatMD.Laika 0.2.1, only
superusers in `local` or `development` can start a build from October. If the web server cannot find
Node.js or npm, see [Build configuration](https://laika.works/docs/configuration). Terminal and CI
builds work independently.

## Take Laika for a walk

Before writing any code, you might want to see what Laika can actually do.

We've recreated the familiar October CMS demonstration theme using Vue 3 and Laika, including its
blog, wiki, CMS components and AJAX examples.

[Explore the live demonstration](https://demo.laika.works/)

Try the AJAX calculator, for example. It calls a PHP handler on the server and displays the result
inside Vue without reloading the page.

Quite a journey for two numbers and a plus sign.

### Install the demonstration theme

To explore the theme locally, run this from your October CMS project root with GitHub SSH access
configured.

```bash
php artisan theme:install RatMD.Laika --from=git@github.com:RatMD/laika-theme.git
```

Keep the `October.Demo` plugin enabled and preview **Laika Demonstration** in the October CMS
backend. The demonstration theme provides a practical reference for structuring your own themes,
integrating CMS components and working with server-side data.

- [Demonstration theme walkthrough](https://laika.works/docs/demo-theme)
- [Demonstration theme source code](https://github.com/RatMD/laika-theme)

## Create your first theme

Let's build a small theme called **Orbit**.

October will serve the home page and pass a greeting from PHP to Vue. Vue will count each orbit
without a round trip to the server. For a more detailed walkthrough, visit
[Create your first theme](https://laika.works/docs/first-theme).

### 1. Create the theme directory

Create a new directory called `orbit` inside your October CMS `themes` directory.

Your finished theme will have the following structure.

```text
themes/
└── orbit/
    ├── assets/
    │   └── build/
    ├── layouts/
    │   └── Home.vue
    ├── pages/
    │   └── Index.vue
    ├── resources/
    │   └── theme.ts
    ├── package.json
    ├── theme.yaml
    └── vite.config.ts
```

The `assets/build` directory will be generated automatically when you build your theme.

### 2. Register your theme

Create a `theme.yaml` file inside `themes/orbit`.

```yaml
name: Orbit
author: Mission Control
description: My first Laika-powered October CMS theme.

require:
    - RatMD.Laika
```

This gives October CMS the information it needs to discover your theme and declares its dependency
on the Laika plugin.

[Learn more about theme registration →](https://laika.works/docs/first-theme#create-the-theme)

### 3. Install the frontend dependencies

Open a terminal inside `themes/orbit` and initialise your npm project.

```bash
npm init -y
npm pkg set type=module
```

Install Vue and laika.js.

```bash
npm install "vue@^3.5.0" "@rat.md/laika@^0.2.2"
```

Next, install Vite and the required development plugins.

```bash
npm install -D vite@7 @vitejs/plugin-vue@6 laravel-vite-plugin@2
```

You're now ready to use Vue, TypeScript and the familiar Vite development workflow. Feel free to add
Tailwind CSS, Bootstrap, Pinia or your favourite collection of npm dependencies whilst you're here.
We won't judge your `node_modules` directory.

### 4. Configure Vite

Create `vite.config.ts` in your theme directory.

```ts
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import laika from '@rat.md/laika/vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    base: '/themes/orbit/assets/build/',
    publicDir: false,

    plugins: [
        laika(),

        laravel({
            input: ['resources/theme.ts'],
            hotFile: 'assets/.hot',
        }),

        vue(),
    ],

    build: {
        manifest: true,
        outDir: 'assets/build',
    },
});
```

The Laika Vite plugin prepares your Vue files for the frontend build and removes the server-side
`<october>` and `<php>` blocks before Vue processes them.

**Plugin order matters.** Keep `laika()` before `vue()`.

If you rename your theme directory, remember to update the `base` path accordingly.

[Learn more about configuring Vite →](https://laika.works/docs/first-theme#set-up-vite)

### 5. Create your first layout

Layouts provide a shared structure for your pages. They're a natural place for navigation, headers,
footers and anything else that should appear across multiple pages.

Create `layouts/Home.vue`.

```vue
<october>
description = "Orbit home layout"
</october>

<template>
    <header>
        <strong>Orbit</strong>
    </header>

    <main>
        <slot />
    </main>

    <footer>
        Built with October CMS and Laika.
    </footer>
</template>
```

If you've worked with Vue before, this should look reassuringly familiar.

The `<october>` block contains the layout configuration, whilst the default `<slot />` determines
where the current page is rendered. You can also import other Vue components, use composables and
manage reactive state just as you would in any other Vue application.

[Learn more about layouts →](https://laika.works/docs/first-theme#create-a-layout)

### 6. Initialise the Vue application

Create `resources/theme.ts`. This file serves as the entry point for your frontend application.

```ts
import { createApp, h } from 'vue';

import {
    createLaikaApp,
    resolvePages,
    resolveLayouts,
} from '@rat.md/laika';

createLaikaApp({
    resolve: resolvePages(
        import.meta.glob('../pages/**/*.vue')
    ),

    resolveLayout: resolveLayouts(
        import.meta.glob('../layouts/**/*.vue')
    ),

    setup({ App, props, plugin, root }) {
        const app = createApp({
            render: () => h(App, props),
        });

        app.use(plugin);
        app.mount(root);

        return app;
    },
});
```

There are three important pieces here.

- `resolve` locates the Vue page selected by October CMS.
- `resolveLayout` resolves the layout defined in your page configuration.
- `setup` creates and mounts your Vue application.

The `setup` function is also where you can register additional Vue plugins, global components or
state management libraries.

[Mount the application →](https://laika.works/docs/first-theme#connect-vue-to-october)

## Create your first page

It's time to bring everything together.

Create `pages/Index.vue` inside your theme.

```vue
<october>
title = "Orbit"
url = "/"
layout = "Home.vue"
</october>

<php>
function onStart(): void
{
    $this['greeting'] = 'Ground control to Laika!';
}
</php>

<template>
    <section>
        <h1>{{ greeting }}</h1>

        <p>
            Welcome to your first Laika-powered website.
        </p>

        <button @click="laps++">
            Orbits completed: {{ laps }}
        </button>
    </section>
</template>

<script lang="ts" setup>
import { ref } from 'vue';

defineProps<{
    greeting: string;
}>();

const laps = ref(0);
</script>
```

Yes, that's PHP inside a .vue file. Perfectly legal. Probably. Don't worry, the Laika Vite plugin
strips it out before it ever reaches the browser.

### What's happening here?

A Laika page combines the familiar configuration and lifecycle of an October CMS page with a Vue
Single-File Component.

#### The `<october>` block

Defines the page title, URL, layout and any CMS components required by the page.

```ini
title = "Orbit"
url = "/"
layout = "Home.vue"
```

October CMS handles the route, and Laika automatically resolves the corresponding Vue layout. You
don't need to import `Home.vue` manually or declare it again using `defineOptions()`.

#### The `<php>` block

Contains server-side PHP code, including October CMS lifecycle methods and AJAX handlers.

```php
function onStart(): void
{
    $this['greeting'] = 'Ground control to Laika!';
}
```

The `onStart()` method runs on the server and prepares the data required by your page. Your PHP code
stays on the server and is excluded from the compiled JavaScript bundle.

#### The optional `<head lang="twig">` block

To give Orbit a description, add this block alongside `<php>` on the page.

```twig
<head lang="twig">
    <meta name="description" content="{{ this.page.title }} — Count your first orbits.">
</head>
```

October renders the tag in the initial HTML, before Vue starts. Laika also updates it when visitors
navigate to the page. See [Twig head](https://laika.works/docs/backend/templating/themes#twig-head)
for a title example and [Pages](https://laika.works/docs/backend/templating/pages) for the page
lifecycle.

#### The `<template>` block

Contains your Vue template, complete with directives, event listeners, components and reactive
expressions.

```vue
<h1>{{ greeting }}</h1>
```

Vue renders the greeting supplied by October CMS and updates the interface whenever reactive values
change.

#### The `<script>` block

Handles your frontend logic using Vue's Composition API.

```ts
defineProps<{
    greeting: string;
}>();

const laps = ref(0);
```

The `greeting` prop receives the value prepared in PHP. The `laps` variable belongs entirely to Vue
and can be updated without communicating with the server. You can also add a `<style scoped>` block,
import stylesheets or use your preferred CSS framework.

## Prepare for lift-off

Build your theme from inside `themes/orbit`.

```bash
npx vite build
```

If your October CMS installation uses a separate `public/` directory, return to the October CMS
project root and refresh the public mirror.

```bash
php artisan october:mirror
```

Now open the October CMS backend and preview your **Orbit** theme. You should see your shared
layout, the greeting from PHP and a button displaying the current number of completed orbits. Click
the button a few times. Vue updates the counter without reloading the page. Refresh the browser to
reset it.

Congratulations! You've just built your first Laika-powered October CMS website.

Mission accomplished.

## During development

Run `npx vite` in `themes/orbit` and leave it running. Visit your usual October CMS URL and edit the
button label in `pages/Index.vue`. Vite updates the Vue template in the browser. Refresh the page
after changing PHP so October can run it again.

For the development server configuration, HTTPS support and local development recommendations, see
the [Development guide](https://laika.works/docs/development).

## Working with layouts and HTML documents

Laika distinguishes between Vue layouts and the HTML document surrounding your application.

- **Vue layouts** define the visual structure shared by your pages, including navigation, headers,
  footers and Vue components.
- **The HTML shell** defines the surrounding document, including the `<html>`, `<head>` and `<body>`
  elements.

Laika provides a built-in HTML shell, so you can get started without creating one yourself. If you
need additional control over the document, you can provide your own implementation using either of
the following files.

```text
layouts/vue-layout.htm
layouts/vue.htm
```

This is particularly useful when integrating third-party scripts, custom document attributes or
additional metadata.

[Learn more about the HTML shell →](https://laika.works/docs/backend/templating/themes#html-shell)

## Working with components

Declare October CMS components in the `<october>` block of a page or layout. Use Vue components
in the `<template>` block to display content and handle navigation. See the
[Components overview](https://laika.works/docs/components) for the complete list.

### Laika Component

Use [`[laika]`](https://laika.works/docs/backend/components/laika) on a page or layout to share
values with Vue, set placeholder defaults, add metadata and control HTTP caching.

### October CMS

| Component | What it does |
| --- | --- |
| [Section](https://laika.works/docs/backend/components/section) | Loads a single Tailor entry, such as a blog post matched by its URL slug. |
| [Collection](https://laika.works/docs/backend/components/collection) | Fetches a list of Tailor entries for a page or layout. |
| [Global](https://laika.works/docs/backend/components/global) | Makes settings from a Tailor global blueprint available to the page. |
| Submission | **Currently unsupported in Laika.** October collects form entries using a Tailor submission blueprint. |
| [Resources](https://laika.works/docs/backend/components/resources) | Adds page-specific styles, scripts, metadata and shared values. |
| [Site Picker](https://laika.works/docs/backend/components/site-picker) | Provides site names and URLs for building a language or site switcher. |
| Translatable | **Currently unsupported in Laika.** October localises page URLs, titles and metadata for each site. |

### Vue components

| Component | What it does |
| --- | --- |
| [`<Head />`](https://laika.works/docs/frontend/components/head) | Updates the document title and other head elements when page data changes. |
| [`<Link />`](https://laika.works/docs/frontend/components/link) | Opens Laika pages without a full reload and uses normal browser navigation for external links. |
| [`<ProgressBar />`](https://laika.works/docs/frontend/components/progress-bar) | Shows a progress bar while Laika loads the next page. |
| [`<Flash />`](https://laika.works/docs/frontend/components/flash) | Displays flash messages returned by October CMS. |
| [`<PageComponent />`](https://laika.works/docs/frontend/components/page-component) | Renders a registered October CMS component by its alias. |
| [`<PageContent />`](https://laika.works/docs/frontend/components/page-content) | Displays the HTML that October CMS generated for the current page. |
| [`<ServerPartial />`](https://laika.works/docs/frontend/components/server-partial) | Requests a Twig partial from October CMS and displays the rendered HTML. |
| [`<OctoberFilter />`](https://laika.works/docs/frontend/components/october-filter) | Renders text as HTML using an October CMS Markdown filter. |

## JavaScript API reference

The [API overview](https://laika.works/docs/api) groups helpers by task. For example, use
`usePage()` in a Vue script to read the current title, or display `{{ $page?.title }}` directly in a
template.

### Runtime

| API | What it does |
| --- | --- |
| [`useLaika()` / `$laika`](https://laika.works/docs/frontend/runtime/laika) | Gives you direct access to the active Laika runtime. |
| [`useRouter()` / `$router`](https://laika.works/docs/frontend/runtime/router) | Navigates between pages and requests partial updates. |
| [`getProgressBar()`](https://laika.works/docs/frontend/runtime/progress-bar) | Lets you read and control the shared progress bar. |

### Page data

| API | What it does |
| --- | --- |
| [`usePayload()` / `$payload`](https://laika.works/docs/frontend/runtime/payload) | Exposes all sections of the current payload as reactive values. |
| [`usePage()` / `$page`](https://laika.works/docs/frontend/runtime/page) | Provides the current page title, URL and properties. |
| [`useShared()` / `$shared`](https://laika.works/docs/frontend/runtime/shared) | Reads values shared by the server with the current page. |
| [`useSite()` / `$site`](https://laika.works/docs/frontend/runtime/site) | Returns the active October CMS site and its locale. |
| [`useTheme()` / `$theme`](https://laika.works/docs/frontend/runtime/theme) | Exposes the active theme and its configured options. |

### October CMS helpers

| API | What it does |
| --- | --- |
| [`useOctober()` / `$october`](https://laika.works/docs/frontend/runtime/october) | Builds October CMS URLs and sends AJAX requests to server handlers. |
| [`useComponent()` / `$components`](https://laika.works/docs/frontend/runtime/component) | Looks up a component by alias so you can read its data or load deferred values. |
| [`useOctoberFilter()`](https://laika.works/docs/frontend/runtime/october-filter) | Applies an October CMS Markdown filter whenever the source text changes. |

## Troubleshooting

Occasionally, even the most carefully planned space missions encounter a small technical difficulty.

Here are a few things worth checking before declaring an emergency.

### My page is completely blank

Open your browser's developer tools and check the Console and Network tabs.

Make sure your JavaScript assets are loading correctly and that the Vite base path matches your
theme directory.

### October CMS cannot find the Vite manifest

Run `npx vite build` inside your theme directory and check that the following file exists.

```text
assets/build/.vite/manifest.json
```

If your installation uses a separate public directory, refresh the October CMS public mirror.

### My PHP variables are missing in Vue

Make sure the variable is assigned during the appropriate PHP lifecycle method and declared as a Vue
prop using `defineProps()`.

The property names must match.

### My layout isn't rendering

Check that the layout filename matches the value defined in your `<october>` block, including its
extension and capitalisation.

Also ensure that `resolveLayout` is configured in your JavaScript entry file and that the layout
contains a default `<slot />`.

### My website still displays the previous theme

Check which theme is currently active or being previewed in the October CMS backend.

We've all been there.

[Visit the complete troubleshooting guide →](https://laika.works/docs/troubleshooting)

## Where to go next

When Orbit is ready to fly, deploy the original Vue files and their compiled assets from the same
revision. October still needs the source files to read routes and run PHP. Leave the local
`assets/.hot` file behind.

You've covered the essentials. From here, you can start exploring the more advanced features of
Laika and gradually turn your little Orbit theme into something out of this world.

- [Explore AJAX handlers and forms](https://laika.works/docs/ajax-forms)
- [Configure your development environment](https://laika.works/docs/development)
- [Prepare your website for production](https://laika.works/docs/production)
- [Explore the demonstration theme](https://laika.works/docs/demo-theme)
- [Browse the complete documentation](https://laika.works/docs)

## Need a little help?

Laika is an open-source project and we're always happy to hear from fellow developers.

If you've discovered a bug, have an idea for a new feature or simply want to share what you've
built, feel free to get in touch.

- [Project website](https://laika.works/)
- [Contact us](https://laika.works/contact-us)
- [GitHub — October CMS plugin](https://github.com/RatMD/laika-plugin)
- [GitHub — JavaScript library](https://github.com/RatMD/laika.js)
- [GitHub — Demonstration theme](https://github.com/RatMD/laika-theme)

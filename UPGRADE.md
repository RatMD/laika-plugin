# Upgrading Laika

Start with the version of **RatMD.Laika** installed in October CMS. If you’re moving from 0.1.x to
0.2.1, follow the [0.2.0 migration](https://laika.works/docs/upgrade-guides#v0-1-0-to-v0-2-0) first,
then complete the 0.2.1 upgrade. Test in development before deploying.

## v0.2.0 to v0.2.1

[Read this guide online](https://laika.works/docs/upgrade-guides#v0-2-0-to-v0-2-1)

Update **RatMD.Laika** to **0.2.1** in October CMS. This upgrade also requires
**`@rat.md/laika` 0.2.2** in every Laika theme. Run both commands in each theme directory
and deploy the rebuilt assets with the plugin update.

```bash
npm install "@rat.md/laika@0.2.2"
npx vite build
```

If your theme already works with 0.2.0, you can keep your existing component declarations.

### Check existing editor builds

If you use **Build Theme** in October, check that you are signed in as a superuser and that
`APP_ENV` is set to `local` or `development`. In other environments, build from the terminal
or in CI. See [build configuration](https://laika.works/docs/configuration#enable-local-builds).

### Check existing titles and metadata

If your page titles or meta fields contain Twig syntax, check how October renders them after
the update. Open the page directly, then navigate to it from another page. Verify that the
[document head](https://laika.works/docs/backend-editor#edit-the-document-head) contains the
expected title and meta tags on both visits.

## v0.1.0 to v0.2.0

[Read this guide online](https://laika.works/docs/upgrade-guides#v0-1-0-to-v0-2-0)

### Update both packages

Update **RatMD.Laika** to **0.2.0** in October CMS. In your theme directory, install
the matching library and its Vue peer dependency.

```bash
npm install "vue@^3.5.0" "@rat.md/laika@0.2.0"
```

### Declare lazy accessors

Review each [lazy accessor](https://laika.works/docs/frontend/runtime/component#lazy-properties)
used with `load()`. Declare the accessor in the page or layout that owns
the component. For example, `sitePicker.load('sites')` needs `lazy[] = sites` in
the [site picker](https://laika.works/docs/backend/components/site-picker) configuration.
Keep `eager[]` for values you need on the first render.

```ini
[sitePicker]
eager[] = isEnabled
lazy[] = sites
```

The [component handle](https://laika.works/docs/frontend/runtime/component#component-handle) may now
omit `class`, `options`, `methods` and `vars`. Guard any code that reads it directly from the
payload.

### Check Tailor relations and HTML

Declare each nested relation explicitly. For example, if a post displays its author
and the author’s social links, add both paths to the
[section](https://laika.works/docs/backend/components/section).

```ini
relations[] = author
relations[] = author.social_links
```

If your theme expects Tailor HTML on the first visit, set `render = 1` on the component.
Without it, Laika defers the markup until it is requested.

If you use `fields` or `relationFields`, render the selected fields in Vue. Laika returns data
only, even when `render = 1` is set. See the example for
[field lists](https://laika.works/docs/backend/components/collection#ordering-and-field-selection).

If you supply a default slot to
[PageComponent](https://laika.works/docs/frontend/components/page-component), check that the
slot renders everything you need. The wrapper skips the HTML request when a slot is present.

### Rebuild and verify

Run `npx vite build` in your [theme directory](https://laika.works/docs/production#build-the-theme),
then open a page directly and visit it again through Vue navigation.
Check that lazy values load and nested records appear. If you use
[`setLayout()`](https://laika.works/docs/frontend/runtime/laika#runtime-methods),
check that the layout changes without relying on mutations to the page component.

If you use [partial updates](https://laika.works/docs/frontend/runtime/router#partial-updates),
test a request with both `only` and `require`. Check that the requested values update and
unrelated props stay intact. Try a filter with no matches. The empty list should replace
the previous results.

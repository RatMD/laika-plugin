/**
 * Collect runtime names referenced by the Vue template and CSS bindings.
 * @param {string} [markup='']
 * @param {string} [styles='']
 * @returns {string[]} Sorted, unique names.
 */
export function vueReferences(markup = '', styles = '') {
    const names = new Set();

    /**
     * Collect identifiers from an expression, skipping strings and property names.
     * @param {string} value
     * @returns {void}
     */
    function expression(value) {
        const code = value.replace(/'(?:\\.|[^'\\])*'|"(?:\\.|[^"\\])*"/g, '');
        for (const match of code.matchAll(/(?<![\w$.])[A-Za-z_$][\w$]*/g)) {
            names.add(match[0]);
        }
    }

    const template = (markup || '').replace(/<!--[\s\S]*?-->/g, '');
    for (const [, tag] of template.matchAll(/<([a-zA-Z_$][\w$-]*)(?=[\s./>])/g)) {
        if (/^[A-Z_$]/.test(tag)) {
            names.add(tag);
        }

        if (tag.includes('-')) {
            names.add(tag.replace(/(?:^|-)(\w)/g, (_, c) => c.toUpperCase()));
        }
    }
    for (const [, expr] of template.matchAll(/\{\{([\s\S]*?)\}\}/g)) {
        expression(expr);
    }
    for (const [, directive, arg, value] of template.matchAll(
        /\s(v-[\w-]+:?|[:@#])([\w.:[\]-]*)(?:\s*=\s*("[^"]*"|'[^']*'))?/g
    )) {
        if (value) {
            expression(value.slice(1, -1));
        } else if (directive === ':' || directive === 'v-bind:') {
            names.add(arg);
        }

        if (arg.startsWith('[')) {
            expression(arg);
        }

        if (directive.startsWith('v-')) {
            names.add(directive.replace(/-([a-z])/g, (_, c) => c.toUpperCase()).replace(/:$/, ''));
        }
    }

    const css = (styles || '').replace(/\/\*[\s\S]*?\*\//g, '');
    for (const [, expr] of css.matchAll(/\bv-bind\(\s*([^)]*)\)/g)) {
        expression(expr.trim().replace(/^(['"])(.*)\1$/, '$2'));
    }

    return [...names].sort();
}

/**
 * Declare only existing Vue files so TypeScript can flag invalid theme aliases.
 * @param {Object} store October editor store.
 * @returns {string} TypeScript module declarations.
 */
export function themeModules(store) {
    const cms = store.getExtension('cms');
    const laika = store.getExtension('ratmd.laika');
    const directories = {
        layouts: cms.getDocumentController('cms-layout').getAllLayoutFilenames(),
        partials: cms.getDocumentController('cms-partial').getAllPartialFilenames(),
        pages: cms.getDocumentController('cms-page').getAllPageFilenames(),
        'resources/components': laika.getDocumentController('vue-component').getAllComponentFilenames()
    };

    return Object.entries(directories)
        .flatMap(([dir, files]) =>
            (files || [])
                .filter(file => typeof file === 'string' && file.endsWith('.vue'))
                .map(file => {
                    const path = '@/' + dir + '/' + file.replaceAll('\\', '/').replace(/^\/+/, '');

                    return (
                        'declare module ' +
                        JSON.stringify(path) +
                        ' { const component: any; export default component; }'
                    );
                })
        )
        .join('\n');
}

const packagePath = 'file:///laika/laika.d.ts';
const workerUrl = new URL('./vue-worker.js', import.meta.url).href;

/**
 * Register Laika types and track template references for one script model.
 * @param {typeof import('monaco-editor')} monaco
 * @param {Object} store October editor store.
 * @param {import('monaco-editor').editor.ITextModel|undefined} model
 * @param {function(): {markup: string, style: string}} getDocument Read the current draft.
 * @returns {(function(): void)|undefined} Debounced refresh callback when TypeScript is available.
 */
export function attachVueTypes(monaco, store, model, getDocument) {
    const defaults = monaco.languages.typescript?.typescriptDefaults;
    if (!defaults || !model) {
        return;
    }
    if (defaults.setWorkerOptions && !defaults.workerOptions?.customWorkerPath) {
        defaults.setWorkerOptions({ ...defaults.workerOptions, customWorkerPath: workerUrl });
    }

    const types = store.getExtension('ratmd.laika').customData.laikaTypes;
    if (types) {
        defaults.addExtraLib(types, packagePath);

        const options = defaults.getCompilerOptions();
        if (options.paths?.['@rat.md/laika']?.[0] !== packagePath) {
            defaults.setCompilerOptions({
                ...options,
                paths: { ...options.paths, '@rat.md/laika': [packagePath] }
            });
        }
    }
    defaults.addExtraLib(themeModules(store), 'file:///laika/theme.d.ts');

    const path = model.uri.toString() + '.usage.d.ts';
    let usage;
    let timer;

    /**
     * Publish the current reference list only when it has changed.
     * @returns {void}
     */
    function update() {
        const { markup, style } = getDocument();
        const names = vueReferences(markup, style);
        const content = '//' + JSON.stringify(names);

        if (defaults.getExtraLibs()[path]?.content !== content) {
            usage = defaults.addExtraLib(content, path);
        }
    }
    update();

    model.onWillDispose(() => {
        clearTimeout(timer);
        usage?.dispose();
    });

    return () => {
        clearTimeout(timer);
        timer = setTimeout(update, 220);
    };
}

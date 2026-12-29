const macros = `
declare function defineProps<T = Record<string, unknown>>(): Readonly<T>;
declare function defineProps<K extends string>(keys: K[]): Readonly<Partial<Record<K, any>>>;
declare function defineProps<T extends object>(options: T): Readonly<Record<keyof T, any>>;
declare function defineEmits<T = Record<string, any[]>>(options?: unknown): T extends (...args: any) => any
    ? T : <K extends keyof T>(event: K, ...args: T[K] extends any[] ? T[K] : any[]) => void;
declare function defineExpose<T extends object>(exposed?: T): void;
declare function defineOptions(options: Record<string, unknown>): void;
declare function defineSlots<T>(): T;
declare function defineModel<T = any>(nameOrOptions?: string | object, options?: object): { value: T };
declare function withDefaults<T, D>(props: T, defaults: D): T & Required<Pick<T, Extract<keyof D, keyof T>>>;
`;

const installed = new WeakSet();

/**
 * Register Vue highlighting and compiler macros once per Monaco instance.
 * @param {typeof import('monaco-editor')} monaco
 * @returns {void}
 */
export function installVueLanguages(monaco) {
    if (installed.has(monaco)) {
        return;
    }
    installed.add(monaco);

    // Some October builds only recognize the generic AMD worker label.
    const environment = window.MonacoEnvironment;

    if (environment?.getWorker) {
        const getWorker = environment.getWorker.bind(environment);

        /**
         * Fall back to the generic October worker for unsupported language labels.
         * @param {string} id
         * @param {string} label
         * @returns {Worker|Promise<Worker>}
         */
        environment.getWorker = (id, label) => {
            try {
                return getWorker(id, label);
            } catch (error) {
                if (!['typescript', 'javascript', 'scss', 'css', 'less', 'html'].includes(label)) {
                    throw error;
                }

                return getWorker(id, 'editorWorkerService');
            }
        };
    }

    const languages = monaco.languages;
    languages.typescript?.typescriptDefaults.addExtraLib(macros, 'file:///laika/vue-macros.d.ts');
    languages.register({ id: 'laika-vue' });
    languages.setLanguageConfiguration('laika-vue', {
        comments: { blockComment: ['<!--', '-->'] },
        brackets: [
            ['<', '>'],
            ['{', '}'],
            ['[', ']'],
            ['(', ')']
        ],
        autoClosingPairs: ['""', "''", '{}', '[]', '()'].map(([open, close]) => ({ open, close }))
    });
    languages.register({ id: 'laika-ini' });
    languages.setMonarchTokensProvider('laika-ini', {
        tokenizer: {
            root: [
                [/^\s*\[.*?\]/, 'type'],
                [/^\s*[;#].*/, 'comment'],
                [/[\w.:-]+(?=\s*(?:\[|=))/, 'attribute.name'],
                [/"[^"]*"|'[^']*'/, 'string'],
                [/\b\d+\b/, 'number'],
                [/=/, 'delimiter']
            ]
        }
    });

    const tokenizer = {
        root: [
            [/<!--/, 'comment', '@comment'],
            [/\{\{/, { token: 'delimiter', next: '@expression', nextEmbedded: 'javascript' }],
            [/<\/?[\w.:-]+/, 'tag', '@tag'],
            [/[^<{]+/, '']
        ],
        comment: [
            [/-->/, 'comment', '@pop'],
            [/./, 'comment']
        ],
        expression: [[/\}\}/, { token: 'delimiter', next: '@pop', nextEmbedded: '@pop' }]],
        tag: [[/\/?>/, 'tag', '@pop'], { include: '@attributes' }],
        attributes: [
            [/\s+/, ''],
            [/(?:v-[\w-]+:?|[:@#])[\w.:[\]-]*/, 'keyword'],
            [/"[^"]*"|'[^']*'/, 'string'],
            [/[\w-]+/, 'attribute.name'],
            [/=/, 'delimiter']
        ]
    };

    // Parse opening attributes separately so lang, setup and scoped are styled
    // even when a block spans lines or the attributes appear in another order.
    for (const [tag, fallback, variants] of [
        [
            'script',
            'javascript',
            { ts: 'typescript', tsx: 'typescript', js: 'javascript', jsx: 'javascript' }
        ],
        ['style', 'css', { scss: 'scss', less: 'less', css: 'css' }],
        ['october', 'laika-ini', {}],
        ['head', 'twig', {}],
        ['php', 'laika-php', {}]
    ]) {
        const opening =
            tag === 'head' ? /<head(?=\s+lang\s*=\s*['"]twig['"])/ : new RegExp('<' + tag + '(?=\\s|>|$)');
        tokenizer.root.unshift([opening, 'tag', '@' + tag + 'Open.' + fallback]);

        tokenizer[tag + 'Open'] = [
            [/\/>/, 'tag', '@pop'],
            [/>/, { token: 'tag', switchTo: '@' + tag + 'Body', nextEmbedded: '$S2' }],
            ...Object.entries(variants).map(([lang, language]) => [
                new RegExp(`(lang)(\\s*=\\s*)(["']${lang}["'])`),
                ['attribute.name', 'delimiter', { token: 'string', switchTo: '@' + tag + 'Open.' + language }]
            ]),
            { include: '@attributes' }
        ];

        tokenizer[tag + 'Body'] = [
            [new RegExp('</' + tag + '\\s*>'), { token: 'tag', next: '@pop', nextEmbedded: '@pop' }]
        ];
    }

    // October PHP fragments omit the opening PHP delimiter.
    languages.register({ id: 'laika-php' });

    window.require(['vs/basic-languages/php/php'], ({ language }) => {
        if (language.tokenizer.phpRoot) {
            languages.setMonarchTokensProvider('laika-php', {
                ...language,
                tokenizer: { ...language.tokenizer, root: [{ include: '@phpRoot' }] }
            });
        }
    });
    languages.setMonarchTokensProvider('laika-vue', { tokenizer, defaultToken: '' });
}

/**
 * Choose a style grammar that also supports nested CSS rules.
 * @param {string|null} source Full Vue source containing the style tag.
 * @param {string} style Contents of the style block.
 * @returns {'less'|'scss'|'css'}
 */
export function styleLanguage(source, style) {
    const tag = source?.match(/<style\b[^>]*>/i)?.[0] || '';
    if (/\blang\s*=\s*['"]less['"]/i.test(tag)) {
        return 'less';
    }
    if (/\blang\s*=\s*['"]scss['"]/i.test(tag) || /\{[^{}]*\{/.test(style || '')) {
        return 'scss';
    }
    return 'css';
}

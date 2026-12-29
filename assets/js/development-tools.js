import { editorSettings, saveEditorSettings } from './editor-settings.js';

const tools = [
    {
        label: 'Clear Cache',
        key: 'C',
        command: 'onClearCache',
        cli: 'php artisan optimize:clear\nphp artisan theme:clear'
    },
    {
        label: 'Optimize October',
        key: 'O',
        command: 'onOptimizeOctober',
        cli: 'php artisan october:optimize'
    },
    { 
        label: 'Build Theme', 
        key: 'B', 
        command: 'onBuildAssets', 
        cli: 'npm run build' 
    }
];

/**
 * Create a toolbar or dialog element with optional text and CSS classes.
 * @param {string} tag
 * @param {string} [text]
 * @param {string} [className]
 * @returns {HTMLElement}
 */
function element(tag, text, className) {
    const node = document.createElement(tag);
    if (text) {
        node.textContent = text;
    }
    if (className) {
        node.className = className;
    }
    if (tag === 'button') {
        node.type = 'button';
    }
    return node;
}

/**
 * Build the form for sidebar widths and the default editor view.
 * @param {HTMLDialogElement} dialog Dialog to close after saving.
 * @returns {HTMLFormElement}
 */
function settingsPanel(dialog) {
    const form = element('form', '', 'laika-settings');
    const settings = editorSettings();
    const widths = element('div', '', 'laika-widths');

    /**
     * Append a required width field to the sidebar settings.
     * @param {string} label
     * @param {number} value Initial width in pixels.
     * @returns {HTMLInputElement}
     */
    function widthField(label, value) {
        const field = element('label', label);
        const input = element('input', '', 'form-control');
        Object.assign(input, {
            type: 'number',
            required: true,
            min: 100,
            max: Number.MAX_SAFE_INTEGER,
            value
        });
        field.append(input);
        widths.append(field);
        return input;
    }

    const small = widthField('Small sidebar (px)', settings.small);
    const large = widthField('Large sidebar (px)', settings.large);
    const label = element('label', 'Default editor');
    const view = element('select', '', 'form-select');
    view.append(new Option('Sections', 'sections'), new Option('Vue Source', 'source'));
    view.value = settings.source ? 'source' : 'sections';
    label.append(view);

    const save = element('button', 'Save Settings', 'btn btn-primary');
    save.type = 'submit';
    form.append(
        widths,
        label,
        element('p', 'Saved in this browser. The editor preference applies when opening Vue files.'),
        save
    );
    form.oninput = () => large.setCustomValidity('');

    /**
     * Validate sidebar widths and save the selected editor preferences.
     * @param {SubmitEvent} event
     * @returns {void}
     */
    form.onsubmit = event => {
        event.preventDefault();
        if (large.valueAsNumber <= small.valueAsNumber) {
            large.setCustomValidity('Choose a width greater than the small sidebar.');
            large.reportValidity();
            return;
        }

        try {
            saveEditorSettings({
                small: small.valueAsNumber,
                large: large.valueAsNumber,
                source: view.value === 'source'
            });
        } catch {
            window.alert('Unable to save settings in this browser.');
            return;
        }

        dialog.close();
        oc.snackbar.show('Laika settings saved.');
    };

    return form;
}

/**
 * Open the Laika dialog with plugin details and editor settings.
 * @param {string} version Plugin version without the leading v.
 * @returns {void}
 */
function about(version) {
    const dialog = element('dialog', '', 'laika-about');
    dialog.setAttribute('aria-label', 'About Laika');

    const links = element('nav');

    for (const [label, symbol, href] of [
        ['Website', 'globe', 'https://laika.works/'],
        ['Documentation', 'book-open', 'https://laika.works/docs'],
        ['GitHub', 'github-logo', 'https://github.com/RatMD/laika-plugin'],
        ['Marketplace', 'storefront', 'https://octobercms.com/plugin/ratmd-laika']
    ]) {
        const link = element('a', label);
        const icon = element('i', '', 'ph ph-' + symbol);
        icon.setAttribute('aria-hidden', 'true');
        link.prepend(icon);
        Object.assign(link, { href, target: '_blank', rel: 'noopener noreferrer' });
        links.append(link);
    }

    const title = element('h3', 'Laika');
    title.append(element('span', 'v' + version, 'laika-version'));

    const strip = element('div', '', 'component-backend-tabs style-primary laika-tabs');
    const container = element('div', '', 'tablist-container');
    const tabs = element('div', '', 'tablist d-flex flex-row');
    container.append(tabs);
    strip.append(container);
    tabs.setAttribute('role', 'tablist');
    tabs.setAttribute('aria-label', 'About Laika');

    const details = element('div');
    const settings = settingsPanel(dialog);
    const panels = [details, settings];

    /**
     * Show one panel and update keyboard focusability for both tabs.
     * @param {number} index Zero-based tab index.
     * @returns {void}
     */
    function activate(index) {
        panels.forEach((panel, i) => {
            panel.hidden = i !== index;
            tabs.children[i].classList.toggle('active', i === index);
            tabs.children[i].tabIndex = i === index ? 0 : -1;
            tabs.children[i].setAttribute('aria-selected', String(i === index));
        });
    }

    panels.forEach((panel, i) => {
        const tab = element('button', i ? 'Settings' : 'Details');
        tab.id = 'laika-about-tab-' + i;
        panel.id = 'laika-about-panel-' + i;
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panel.id);
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', tab.id);
        tab.onclick = () => activate(i);

        /**
         * Move between dialog tabs using the keyboard.
         * @param {KeyboardEvent} event
         * @returns {void}
         */
        tab.onkeydown = event => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) {
                return;
            }
            event.preventDefault();

            const next = event.key === 'Home' ? 0 : event.key === 'End' ? 1 : 1 - i;
            activate(next);
            tabs.children[next].focus();
        };
        tabs.append(tab);
    });

    activate(0);
    dialog.append(title, strip, details, settings);
    details.append(links);

    for (const tool of tools) {
        details.append(element('strong', tool.label), element('pre', tool.cli));
    }

    const close = element('button', 'Close', 'btn btn-default');
    close.onclick = () => dialog.close();

    dialog.append(close);
    dialog.onclose = () => dialog.remove();
    document.body.append(dialog);
    dialog.showModal();
}

/**
 * Add the Development Tools menu to the October editor navigator.
 * @param {HTMLElement} navigator
 * @param {{canRunTemplateActions: boolean, buildDisabledReason: string|null, laikaVersion: string}} data
 * @param {string} id Toolbar element ID.
 * @returns {void}
 */
export function installDevelopmentTools(navigator, data, id) {
    const toolbar = element('div', '', 'laika-template-toolbar');
    toolbar.id = id;

    const toggle = element('button', '', 'btn btn-default btn-sm');
    toggle.title = 'Development Tools';
    toggle.setAttribute('aria-label', toggle.title);
    toggle.setAttribute('aria-expanded', 'false');
    toggle.append(element('i', '', 'ph ph-gear'), element('i', '', 'icon-angle-down'));

    const menu = element('div', '', 'laika-tools-menu');
    menu.popover = 'auto';
    toggle.popoverTargetElement = menu;

    menu.addEventListener('beforetoggle', event => {
        const open = event.newState === 'open';
        toggle.setAttribute('aria-expanded', String(open));

        if (open) {
            const rect = toggle.getBoundingClientRect();
            const width = Math.min(244, window.innerWidth * 0.96);
            menu.style.left = Math.max(6, Math.min(rect.right, window.innerWidth - 6) - width) + 'px';
            menu.style.top = Math.max(6, Math.min(rect.bottom + 5, window.innerHeight - 226)) + 'px';
        }
    });

    /**
     * Send a Laika command through the October editor.
     * @param {string} command Backend handler name.
     * @param {Object} [extra] Additional request fields.
     * @returns {PromiseLike<Object>} Backend response.
     */
    const request = (command, extra = {}) =>
        $.oc.editor.application.ajaxRequest('onCommand', {
            extension: 'ratmd.laika',
            command,
            ...extra
        });

    /**
     * Run a maintenance command and restore the toolbar when it finishes.
     * @param {(typeof tools)[number]} tool
     * @returns {Promise<void>}
     */
    async function run(tool) {
        if (toggle.disabled || !data.canRunTemplateActions || isBuildDisabled(tool)) {
            return;
        }

        menu.hidePopover();
        toggle.disabled = true;
        toolbar.classList.add('is-processing');

        try {
            let args = {};

            if (tool.command === 'onBuildAssets') {
                const status = await request('onBuildStatus');

                if (status.hot) {
                    window.alert(
                        `Vite development mode detected for ${status.theme} (assets/.hot). Stop Vite before building.`
                    );
                    return;
                }

                if (
                    !window.confirm(
                        `Build assets for ${status.theme}?\nOctober environment: ${status.environment}\n\nnpm run ${status.name}\n${status.script}`
                    )
                ) {
                    return;
                }

                args = { theme: status.theme, name: status.name, script: status.script };
            }

            const result = await request(tool.command, args);
            if (result.output) {
                console.info('[Laika] ' + result.output);
            }

            oc.snackbar.show(result.message);
        } catch (error) {
            $.oc.editor.page.showAjaxErrorAlert(error, 'Development Tools');
        } finally {
            toggle.disabled = false;
            toolbar.classList.remove('is-processing');
        }
    }

    /**
     * Apply the server's build restriction to both menu and keyboard actions.
     * @param {(typeof tools)[number]} tool
     * @returns {boolean}
     */
    function isBuildDisabled(tool) {
        return tool.command === 'onBuildAssets' && data.buildDisabledReason !== null;
    }

    if (data.canRunTemplateActions) {
        for (const tool of tools) {
            const item = element('button', tool.label);
            item.disabled = isBuildDisabled(tool);
            item.title = item.disabled ? data.buildDisabledReason : tool.cli;
            if (item.disabled) {
                item.setAttribute('aria-description', item.title);
            }

            item.append(element('kbd', 'Alt+Shift+' + tool.key));
            item.onclick = () => run(tool);
            menu.append(item);
        }

        /**
         * Handle development shortcuts while the editor is active.
         * @param {KeyboardEvent} event
         * @returns {void}
         */
        function shortcut(event) {
            if (!toolbar.isConnected) {
                window.removeEventListener('keydown', shortcut, true);
                return;
            }

            if (
                !event.altKey ||
                !event.shiftKey ||
                event.ctrlKey ||
                event.metaKey ||
                event.repeat ||
                event.isComposing ||
                event.defaultPrevented ||
                document.querySelector('dialog[open], .modal.show')
            ) {
                return;
            }

            const tool = tools.find(item => event.code === 'Key' + item.key);
            if (!tool || isBuildDisabled(tool)) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();
            run(tool);
        }

        window.addEventListener('keydown', shortcut, true);
        menu.append(element('hr'));
    }

    /**
     * Resize the main editor sidebar and persist its width through October.
     * @param {boolean} reset Restore 400 px instead of switching between the saved widths.
     * @returns {void}
     */
    function resizeSidebar(reset) {
        menu.hidePopover();

        // Persist the width through October without reloading open drafts.
        let splitter = $.oc.editor.application.$refs?.navigator?.$parent;
        while (splitter && splitter.uniqueKey !== 'editor-main-view') {
            splitter = splitter.$parent;
        }

        if (typeof splitter?.saveSize !== 'function') {
            oc.snackbar.show('Could not find the editor sidebar.');

            return;
        }

        const { small, large } = editorSettings();
        const limit = Math.max(100, splitter.$el.clientWidth - 100);
        const midpoint = (Math.min(small, limit) + Math.min(large, limit)) / 2;
        const target = reset ? 400 : splitter.size < midpoint ? large : small;

        splitter.size = Math.min(target, limit);
        splitter.saveSize();
    }

    const swap = element('button', 'Toggle Sidebar');
    swap.onclick = () => resizeSidebar(false);

    const reset = element('button', 'Reset Sidebar');
    reset.title = 'Restore the editor sidebar to 400 px';
    reset.onclick = () => resizeSidebar(true);

    menu.append(swap, reset, element('hr'));

    const info = element('button', 'About Laika');
    info.onclick = () => {
        menu.hidePopover();
        about(data.laikaVersion);
    };
    menu.append(info);

    toolbar.append(element('span', 'Development Tools', 'laika-template-toolbar-label'), toggle, menu);
    navigator.prepend(toolbar);
}

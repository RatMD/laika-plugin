import { CmsDocumentComponentBase } from '../../../../../../../modules/cms/assets/js/cms.editor.extension.documentcomponent.base.js';
import EditorModelDefinition from '../../../../../../../modules/backend/vuecomponents/monacoeditor/assets/js/modeldefinition.js';
import { DocumentComponentBase } from '../../../../../../../modules/editor/assets/js/editor.extension.documentcomponent.base.js';
import { installVueLanguages, styleLanguage } from './languages.js?v=0.2.1-2';
import { attachVueTypes } from './vue-types.js';
import { editorSettings } from '../../../../assets/js/editor-settings.js';

export default {
    extends: CmsDocumentComponentBase,

    /**
     * Initialize the Monaco models and select the initial editor view.
     * @returns {Object}
     */
    data: function () {
        const defSource = new EditorModelDefinition(
            'html',
            'Vue Source',
            {},
            '_vueSource',
            'backend-icon-background monaco-document seti-vue',
            'source.vue'
        );

        const defMarkup = new EditorModelDefinition(
            'html',
            'Template',
            {},
            'markup',
            'backend-icon-background monaco-document seti-html'
        );
        defMarkup.setModelTags(['vue-markup']);

        const hasHead = ['cms-page', 'cms-layout', 'vue-page', 'vue-layout'].includes(
            this.componentData.documentType
        );
        const defHead = new EditorModelDefinition(
            'twig',
            'Head',
            {},
            '_twigHead',
            'backend-icon-background monaco-document seti-html'
        );
        defHead.setModelTags(['vue-head', 'cms-markup']);

        const defSetup = new EditorModelDefinition(
            'typescript',
            'Script',
            {},
            'setup',
            'backend-icon-background monaco-document seti-ts',
            'setup.ts'
        );
        defSetup.setModelTags(['vue-setup']);

        const defStyle = new EditorModelDefinition(
            'css',
            'Styles',
            {},
            'style',
            'backend-icon-background monaco-document seti-css'
        );
        defStyle.setModelTags(['vue-style']);

        const defPhp = new EditorModelDefinition(
            'php',
            'PHP',
            {},
            'code',
            'backend-icon-background monaco-document php'
        );
        defPhp.setAutoPrefix('<?php\n\n', /^\s*<\?(?:php)?\n*/);
        defPhp.setModelTags(['vue-php']);

        const initialFileName = String(this.componentData?.document?.fileName || '');
        const selectedFileType = initialFileName.toLowerCase().endsWith('.htm') ? 'htm' : 'vue';
        const settingsTitleKeys = {
            'cms-page': 'cms::lang.editor.page',
            'cms-layout': 'cms::lang.editor.layout',
            'cms-partial': 'cms::lang.editor.partial'
        };

        return {
            documentSettingsPopupTitle: this.trans(
                settingsTitleKeys[this.componentData.documentType] || 'editor::lang.common.document'
            ),
            documentTitleProperty: 'fileName',
            selectedFileType,
            codeEditorModelDefinitions:
                selectedFileType === 'htm'
                    ? [defMarkup, defPhp]
                    : [defMarkup, ...(hasHead ? [defHead] : []), defSetup, defStyle, defPhp],
            refreshReferences: null,
            sourceMode:
                selectedFileType === 'vue' &&
                !this.componentData.metadata?.isNewDocument &&
                editorSettings().source,
            sourceSnapshot: null,
            sectionsSnapshot: null,
            defSource,
            hasHead,
            defHead,
            defMarkup,
            defSetup,
            defStyle,
            defPhp
        };
    },

    watch: {
        /**
         * Refresh script references when the template changes.
         * @returns {void}
         */
        'documentData.markup'() {
            this.refreshReferences?.();
        },

        /**
         * Update the style grammar and script references after a style edit.
         * @returns {void}
         */
        'documentData.style'() {
            this.refreshStyleLanguage();
            this.refreshReferences?.();
        }
    },

    computed: {
        /**
         * Build the toolbar for the current template format and editor view.
         * @returns {Object[]}
         */
        toolbarElements: function computeToolbarElements() {
            return this.postProcessToolbarElements([
                {
                    type: 'dropdown',
                    icon: 'icon-file-code-o',
                    labelFromSelectedItem: true,
                    hidden: !this.isNewDocument || this.sourceMode,
                    menuitems: [
                        {
                            type: 'radiobutton',
                            label: 'Vue (.vue)',
                            command: 'set-template-format@vue',
                            checked: this.selectedFileType === 'vue'
                        },
                        {
                            type: 'radiobutton',
                            label: 'October (.htm)',
                            command: 'set-template-format@htm',
                            checked: this.selectedFileType === 'htm'
                        }
                    ]
                },
                {
                    type: 'button',
                    icon: 'icon-save-cloud',
                    label: this.trans('backend::lang.form.save'),
                    hotkey: 'ctrl+s, cmd+s',
                    tooltip: this.trans('backend::lang.form.save'),
                    tooltipHotkey: '⌃S, ⌘S',
                    command: 'save'
                },
                {
                    type: 'button',
                    icon: 'icon-file-code-o',
                    label: this.sourceMode ? 'Sections' : 'Vue Source',
                    tooltip: this.sourceMode ? 'Edit individual sections' : 'Edit the complete Vue file',
                    command: 'toggle-vue-source',
                    hidden: this.selectedFileType !== 'vue'
                },
                {
                    type: 'button',
                    icon: 'icon-settings',
                    label: this.trans('editor::lang.common.settings'),
                    command: 'settings',
                    hidden: this.sourceMode || !this.hasSettingsForm
                },
                this.sourceMode ? [] : this.customToolbarButtons,
                {
                    type: 'button',
                    icon: 'icon-components',
                    label: this.trans('cms::lang.editor.component_list'),
                    command: 'show-components',
                    hidden: this.sourceMode
                },
                {
                    type: 'separator'
                },
                {
                    type: 'button',
                    icon: 'icon-info-circle',
                    label: this.trans('cms::lang.editor.info'),
                    command: 'show-template-info',
                    disabled: this.isNewDocument
                },
                {
                    type: 'separator'
                },
                {
                    type: 'button',
                    icon: 'icon-delete',
                    disabled: this.isNewDocument,
                    command: 'delete',
                    hotkey: 'shift+option+d',
                    tooltip: this.trans('backend::lang.form.delete'),
                    tooltipHotkey: '⇧⌥D'
                },
                {
                    type: 'button',
                    icon: this.documentHeaderCollapsed ? 'icon-angle-down' : 'icon-angle-up',
                    command: 'document:toggleToolbar',
                    fixedRight: true,
                    tooltip: this.trans('editor::lang.common.toggle_document_header')
                }
            ]);
        }
    },

    methods: {
        /**
         * Apply the selected file extension to the draft and the outgoing document.
         * @param {Object} documentData
         * @returns {void}
         */
        ensureTemplateFileExtension: function ensureTemplateFileExtension(documentData) {
            const currentFileName = String(documentData.fileName || 'new-template').trim();
            const normalizedFileName = currentFileName.replace(/\.[^/.]+$/, '') + `.${this.selectedFileType}`;

            documentData.fileName = normalizedFileName;
            this.documentData.fileName = normalizedFileName;
        },

        /**
         * Prepare the save payload and preserve the original Vue source when possible.
         * @param {Object} [inspectorDocumentData] Values supplied by the settings inspector.
         * @returns {Object}
         */
        getSaveDocumentData: function getSaveDocumentData(inspectorDocumentData) {
            this.ensureTemplateFileExtension(inspectorDocumentData || this.documentData);

            const result = CmsDocumentComponentBase.methods.getSaveDocumentData.call(
                this,
                inspectorDocumentData
            );

            if (this.selectedFileType !== 'vue') {
                delete result._vueSource;
            } else if (
                this.sourceMode ||
                (this.sectionsSnapshot && !inspectorDocumentData && this.sectionsSnapshot === this.sectionValues())
            ) {
                result._vueExact = 1;
            }

            return result;
        },

        /**
         * Handle Laika actions and delegate standard commands to October.
         * @param {string} command
         * @param {boolean} isHotkey
         * @returns {void}
         */
        onToolbarCommand: function onToolbarCommand(command, isHotkey) {
            if (command === 'toggle-vue-source') {
                this.toggleSource();
                return;
            }
            if (this.sourceMode && ['settings', 'show-components'].includes(command)) {
                return;
            }
            if (command === 'set-template-format@vue') {
                this.setTemplateFormat('vue');
                return;
            }
            if (command === 'set-template-format@htm') {
                this.setTemplateFormat('htm');
                return;
            }
            CmsDocumentComponentBase.methods.onToolbarCommand.call(this, command, isHotkey);
        },

        /**
         * Update the filename and visible sections of a new template.
         * @param {'vue'|'htm'} extension
         * @returns {void}
         */
        setTemplateFormat: function setTemplateFormat(extension) {
            if (!this.isNewDocument || this.selectedFileType === extension) {
                return;
            }

            const currentFileName = String(this.documentData.fileName || 'new-template');
            this.documentData.fileName = currentFileName.replace(/\.[^/.]+$/, '') + `.${extension}`;
            this.selectedFileType = extension;

            if (extension === 'htm') {
                const currentModelUri = this.$refs.editor?.getCurrentModelUri();
                if ([this.defHead, this.defSetup, this.defStyle].some(model => model.uriString === currentModelUri)) {
                    this.$refs.editor.onTabSelected(this.defMarkup.uriString, currentModelUri);
                }
                this.codeEditorModelDefinitions = [this.defMarkup, this.defPhp];
            } else {
                this.codeEditorModelDefinitions = [
                    this.defMarkup,
                    ...(this.hasHead ? [this.defHead] : []),
                    this.defSetup,
                    this.defStyle,
                    this.defPhp
                ];
            }

            this.updateTabLabel(this.documentData.fileName);
        },

        /**
         * List the fields stored at the root of the template document.
         * @returns {string[]}
         */
        getRootProperties: function () {
            return [
                '_vueSource',
                '_october',
                '_twigHead',
                'components',
                'fileName',
                'markup',
                'setup',
                'style',
                'code'
            ];
        },

        /**
         * List the fields editable without opening the settings dialog.
         * @returns {string[]}
         */
        getMainUiDocumentProperties: function getMainUiDocumentProperties() {
            return [
                '_vueSource',
                '_october',
                '_twigHead',
                'components',
                'description',
                'fileName',
                'markup',
                'setup',
                'style',
                'code'
            ];
        },

        /**
         * Sync the navigator node with the saved document paths.
         * @param {string} title Title passed by October. The navigator uses the file path.
         * @returns {void}
         */
        updateNavigatorNodeUserData: function updateNavigatorNodeUserData(title) {
            this.documentNavigatorNode.userData.filename = this.documentMetadata.path;
            this.documentNavigatorNode.userData.path = this.documentMetadata.navigatorPath;
        },

        /**
         * Load the document into Monaco and establish the baseline for tracking changes.
         * @param {Object} data Load response passed by October.
         * @returns {void}
         */
        documentLoaded: function documentLoaded(data) {
            if (typeof this.documentData._vueSource !== 'string') {
                this.sourceMode = false;
            }

            if (Array.isArray(this.documentData.components)) {
                this.documentData.components = this.documentData.components.filter(component => {
                    const name = String(component.name || '').toLowerCase();

                    return name !== '_october' && name !== 'resources';
                });
            }
            this.sourceSnapshot = this.documentData._vueSource ?? null;
            this.sectionsSnapshot = this.sectionValues();

            // The component filter and empty fields are part of loading, not user edits.
            if (this.$refs.editor && this.sourceMode) {
                this.$refs.editor.updateValue(this.defSource, this.sourceSnapshot);
                this.applyLanguages();
            } else if (this.$refs.editor) {
                this.$refs.editor.updateValue(this.defMarkup, this.documentData.markup);

                if (this.hasHead && this.selectedFileType === 'vue') {
                    this.$refs.editor.updateValue(this.defHead, this.documentData._twigHead ?? '');
                }

                this.$refs.editor.updateValue(this.defSetup, this.documentData.setup);
                this.$refs.editor.updateValue(this.defStyle, this.documentData.style);
                this.$refs.editor.updateValue(this.defPhp, this.documentData.code);
                this.applyLanguages();
            }

            this.lastSavedDocumentData = $.oc.vueUtils.getCleanObject(this.documentData);
        },

        /**
         * Serialize section data for comparison without the filename or full source.
         * @returns {string}
         */
        sectionValues() {
            const { _vueSource, fileName, ...sections } = this.documentData;

            return JSON.stringify(sections);
        },

        /**
         * Convert the draft and reject the result if the document changes during the request.
         * @param {'source'|'sections'} direction Target representation.
         * @param {Object} documentData Draft to convert.
         * @returns {Promise<{source?: string, document?: Object}>}
         */
        async convertVue(direction, documentData) {
            this.processing = true;
            const snapshot = JSON.stringify(this.documentData);

            try {
                const result = await this.ajaxRequest('onCommand', {
                    extension: 'ratmd.laika',
                    command: 'onConvertVue',
                    type: this.componentData.documentType,
                    direction,
                    documentData
                });

                if (snapshot !== JSON.stringify(this.documentData)) {
                    throw new Error('The document changed. Please retry.');
                }

                return result;
            } catch (error) {
                if (error.responseText) {
                    $.oc.editor.page.showAjaxErrorAlert(error, 'Vue Source');
                } else {
                    oc.snackbar.show(error.message || 'Unable to convert Vue source.');
                }

                throw error;
            } finally {
                this.processing = false;
            }
        },

        /**
         * Refresh the sections and inspector from the edited Vue source without saving.
         * @returns {Promise<void>}
         */
        async readSource() {
            const source = this.documentData._vueSource ?? '';
            if (source === this.sourceSnapshot) {
                return;
            }

            const { document } = await this.convertVue('sections', { _vueSource: source });
            const { fileName } = this.documentData;
            const components = (document.components || []).filter(
                item => !['_october', 'resources'].includes(item.name.toLowerCase())
            );
            this.documentData = { ...document, fileName, components, _vueSource: source };
            this.documentCreatedOrLoaded();
            this.sourceSnapshot = source;
            this.sectionsSnapshot = this.sectionValues();
        },

        /**
         * Switch between Vue source and sections while preserving the draft.
         * @returns {Promise<void>}
         */
        async toggleSource() {
            if (this.processing) {
                return;
            }

            try {
                if (this.sourceMode) {
                    await this.readSource();
                } else if (this.sourceSnapshot === null || this.sectionsSnapshot !== this.sectionValues()) {
                    const { source } = await this.convertVue('source', this.getSaveDocumentData());
                    this.documentData._vueSource = source;
                    this.sourceSnapshot = source;
                    this.sectionsSnapshot = this.sectionValues();
                }

                this.sourceMode = !this.sourceMode;
            } catch {
                // Keep the draft and the current view when conversion fails.
            }
        },

        /**
         * Sync source edits before delegating the save operation to October.
         * @param {...unknown} args Arguments forwarded to the October save handler.
         * @returns {Promise<unknown>}
         */
        async saveDocument(...args) {
            if (this.sourceMode) {
                await this.readSource();
            }
            return DocumentComponentBase.methods.saveDocument.apply(this, args);
        },

        /**
         * Register Vue languages and connect the script model to template references.
         * @param {typeof import('monaco-editor')} monaco
         * @param {import('monaco-editor').editor.IStandaloneCodeEditor} editor
         * @returns {void}
         */
        onMonacoLoaded(monaco, editor) {
            installVueLanguages(monaco);
            this.refreshReferences = null;

            if (this.selectedFileType === 'vue' && !this.sourceMode) {
                const script = this.$refs.editor.findModelReferenceByUri(this.defSetup.uriString);
                this.refreshReferences = attachVueTypes(
                    monaco,
                    this.store,
                    script?.model,
                    () => this.documentData
                );
            }

            CmsDocumentComponentBase.methods.onMonacoLoaded.call(this, monaco, editor);
            this.applyLanguages();
        },

        /**
         * Apply the Vue and style grammars to the active Monaco models.
         * @returns {void}
         */
        applyLanguages() {
            const editor = this.$refs.editor;
            if (!editor?.editor || this.selectedFileType !== 'vue') {
                return;
            }
            editor.updateLanguage(this.sourceMode ? this.defSource : this.defMarkup, 'laika-vue');

            if (!this.sourceMode) {
                editor.updateLanguage(
                    this.defStyle,
                    styleLanguage(this.documentData._vueSource, this.documentData.style)
                );
            }
        },

        /**
         * Reevaluate the style grammar when edits introduce nested CSS.
         * @returns {void}
         */
        refreshStyleLanguage() {
            if (!this.sourceMode && this.selectedFileType === 'vue' && this.$refs.editor?.editor) {
                this.$refs.editor.updateLanguage(
                    this.defStyle,
                    styleLanguage(this.documentData._vueSource, this.documentData.style)
                );
            }
        },

        /**
         * Bind the editor models to the current document and initialize optional fields.
         * @returns {void}
         */
        documentCreatedOrLoaded: function documentCreatedOrLoaded() {
            if (typeof this.documentData.description !== 'string') {
                this.documentData.description = '';
            }

            this.defSource.setHolderObject(this.documentData);
            this.defMarkup.setHolderObject(this.documentData);

            if (this.hasHead) {
                this.documentData._twigHead ??= '';
                this.defHead.setHolderObject(this.documentData);
            }

            this.defSetup.setHolderObject(this.documentData);
            this.defStyle.setHolderObject(this.documentData);
            this.defPhp.setHolderObject(this.documentData);
        }
    }
};

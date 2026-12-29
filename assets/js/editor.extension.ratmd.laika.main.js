import { ExtensionBase } from '../../../../../modules/editor/assets/js/editor.extension.base.js';
import { CmsEditorExtension } from '../../../../../modules/cms/assets/js/cms.editor.extension.js';
import { makeCmsIntellisense } from '../../../../../modules/cms/assets/js/cms.editor.intellisense.js';
import CmsAssetEditor from '../../../../../modules/cms/vuecomponents/asseteditor/assets/js/asseteditor.js';
import { DocumentControllerPage } from '../../../../../modules/cms/assets/js/cms.editor.extension.documentcontroller.page.js';
import { DocumentControllerLayout } from '../../../../../modules/cms/assets/js/cms.editor.extension.documentcontroller.layout.js';
import { DocumentControllerPartial } from '../../../../../modules/cms/assets/js/cms.editor.extension.documentcontroller.partial.js';
import {
    DocumentControllerComponent,
    LaikaDocumentControllerLayout,
    LaikaDocumentControllerPage,
    LaikaDocumentControllerPartial,
    DocumentControllerResource,
    DocumentControllerType
} from './extension.document_controller.component.js';
import { installDevelopmentTools } from './development-tools.js?v=0.2.1-7';

const templateToolbarId = 'laika-template-toolbar';
let cmsEditorExtensionInstance = null;
const getCoreAssetDocumentLanguage = CmsAssetEditor.methods.getDocumentLanguage;

/**
 * Resolve the asset language and delegate other extensions to October.
 * @param {string} fileName
 * @returns {string} Monaco language identifier.
 */
CmsAssetEditor.methods.getDocumentLanguage = function getDocumentLanguage(fileName) {
    const normalizedFileName = String(fileName || '').toLowerCase();

    if (normalizedFileName.endsWith('.ts') || normalizedFileName.endsWith('.tsx')) {
        return 'typescript';
    } else if (normalizedFileName.endsWith('.jsx')) {
        return 'javascript';
    } else if (normalizedFileName.endsWith('.json')) {
        return 'json';
    } else {
        return getCoreAssetDocumentLanguage.call(this, fileName);
    }
};

/**
 * Add or replace Laika nodes in the CMS navigator by unique key.
 * @param {LaikaEditorExtension} extension
 * @returns {void}
 */
function mergeLaikaNavigatorNodes(extension) {
    if (!cmsEditorExtensionInstance) {
        return;
    }

    const cmsSection = cmsEditorExtensionInstance.state.navigatorSections.find(
        section => section.uniqueKey === 'cms' || section.uniqueKey === 'cms:cms'
    );
    if (!cmsSection) {
        return;
    }

    const nodes = extension.customData?.cmsNavigatorNodes || [];
    nodes.forEach(node => {
        const existingIndex = cmsSection.nodes.findIndex(
            existingNode => existingNode.uniqueKey === node.uniqueKey
        );

        if (existingIndex === -1) {
            cmsSection.nodes.push(node);
        } else {
            cmsSection.nodes.splice(existingIndex, 1, node);
        }
    });
}

/**
 * Install the toolbar once October has mounted the navigator.
 * @param {LaikaEditorExtension} extension
 * @param {number} [attempt=0] Number of previous animation frames checked.
 * @returns {void}
 */
function installTemplateToolbar(extension, attempt = 0) {
    if (!extension.customData || document.getElementById(templateToolbarId)) {
        return;
    }

    const navigator = document.querySelector('.editor-navigator');
    if (!navigator) {
        if (attempt < 120) {
            window.requestAnimationFrame(() => installTemplateToolbar(extension, attempt + 1));
        }

        return;
    }

    installDevelopmentTools(navigator, extension.customData, templateToolbarId);
}

class LaikaCmsEditorExtension extends CmsEditorExtension {
    /**
     * Match the case-insensitive filename validation used by the CMS backend.
     * @param {Object[]} settingsFields
     * @param {string} documentType
     * @returns {Object[]} Processed settings fields.
     */
    preprocessSettingsFields(settingsFields, documentType) {
        const processedFields = super.preprocessSettingsFields(settingsFields, documentType);
        const templateDocumentTypes = ['cms-page', 'cms-layout', 'cms-partial'];
        if (!templateDocumentTypes.includes(documentType)) {
            return processedFields;
        }

        processedFields.some(field => {
            if (field.property !== 'fileName' || !field.validation?.regex) {
                return false;
            }
            field.validation.regex.pattern = '^[a-zA-Z0-9\\_\\-\\.\\/]+$';
            return true;
        });

        return processedFields;
    }

    /**
     * Initialize the CMS extension and retain it for navigator updates.
     * @param {Object} initialState
     * @returns {void}
     */
    setInitialState(initialState) {
        super.setInitialState(initialState);
        cmsEditorExtensionInstance = this;
    }

    /**
     * Replace the page, layout and partial controllers with their Laika variants.
     * @returns {Function[]} Document controller constructors.
     */
    listDocumentControllerClasses() {
        return super.listDocumentControllerClasses().map(controllerClass => {
            if (controllerClass === DocumentControllerPage) {
                return LaikaDocumentControllerPage;
            }
            if (controllerClass === DocumentControllerLayout) {
                return LaikaDocumentControllerLayout;
            }
            if (controllerClass === DocumentControllerPartial) {
                return LaikaDocumentControllerPartial;
            }
            return controllerClass;
        });
    }
}

class LaikaEditorExtension extends ExtensionBase {
    intellisense;

    /**
     * Initialize CMS completions, navigator nodes and the development toolbar.
     * @param {Object} initialState
     * @returns {void}
     */
    setInitialState(initialState) {
        super.setInitialState(initialState);

        this.intellisense = makeCmsIntellisense(this.state.customData);
        mergeLaikaNavigatorNodes(this);
        installTemplateToolbar(this);
    }

    /**
     * List the controllers for Vue components, resources and type definitions.
     * @returns {Function[]} Document controller constructors.
     */
    listDocumentControllerClasses() {
        return [DocumentControllerComponent, DocumentControllerResource, DocumentControllerType];
    }

    /**
     * Look up the toolbar settings buttons for a document type.
     * @param {string} documentType
     * @returns {Object[]|undefined}
     */
    getCustomToolbarSettingsButtons(documentType) {
        return this.state.customData.customToolbarSettingsButtons[documentType];
    }
}

oc.editorExtensions = oc.editorExtensions || {};
oc.editorExtensions['cms'] = LaikaCmsEditorExtension;
oc.editorExtensions['ratmd.laika'] = LaikaEditorExtension;

export { LaikaEditorExtension };

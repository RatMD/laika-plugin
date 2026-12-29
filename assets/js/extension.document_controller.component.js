import { DocumentControllerBase } from '../../../../../modules/editor/assets/js/editor.extension.documentcontroller.base.js';
import { utils as treeviewUtils } from '../../../../../modules/backend/vuecomponents/treeview/assets/js/classes/index.js';
import { DocumentControllerPage } from '../../../../../modules/cms/assets/js/cms.editor.extension.documentcontroller.page.js';
import { DocumentControllerLayout } from '../../../../../modules/cms/assets/js/cms.editor.extension.documentcontroller.layout.js';
import { DocumentControllerPartial } from '../../../../../modules/cms/assets/js/cms.editor.extension.documentcontroller.partial.js';

const vueDocumentDefaultNames = {
    'cms-page': 'NewPage.vue',
    'cms-layout': 'new-layout.vue',
    'cms-partial': 'new-partial.vue'
};

/**
 * Open a new Vue template when the command matches the controller.
 * @param {DocumentControllerPage|DocumentControllerLayout|DocumentControllerPartial} controller
 * @param {Object} commandObj
 * @param {Object} payload Additional data supplied by the editor.
 * @returns {void}
 */
function openNewTemplateDocument(controller, commandObj, payload) {
    if (!commandObj.hasParameter) {
        throw new Error(
            `Invalid create-document command: ${commandObj.fullCommand}. The command parameter is missing.`
        );
    }
    if (commandObj.parameter !== controller.documentType) {
        return;
    }

    const documentKey = $.oc.domIdManager.generate(controller.documentType);
    const documentData = $.oc.vueUtils.getCleanObject(
        controller.parentExtension.getNewDocumentData(controller.documentType, commandObj)
    );
    const currentFileName = String(
        documentData.document.fileName || vueDocumentDefaultNames[controller.documentType]
    );

    documentData.document.fileName = currentFileName.replace(/\.[^/.]+$/, '') + '.vue';
    documentData.label = documentData.document.fileName;

    if (controller.documentType === 'cms-page' && !documentData.document.url) {
        documentData.document.url = '/new-page';
    }

    controller.onBeforeDocumentCreated(commandObj, payload, documentData);

    $.oc.editor.application.openTab({
        key: `${controller.editorNamespace}:${controller.documentType}:${documentKey}`,
        label: documentData.label,
        icon: documentData.icon,
        component: 'ratmd-laika-sfc-editor',
        componentData: {
            key: documentKey,
            metadata: documentData.metadata,
            document: documentData.document,
            namespace: controller.editorNamespace,
            documentType: controller.documentType
        }
    });
}

/**
 * Handle Vue files belonging to this controller in the Laika editor.
 * @param {DocumentControllerPage|DocumentControllerLayout|DocumentControllerPartial} controller
 * @param {Object} commandObj
 * @param {Object} nodeData Navigator node selected by the user.
 * @returns {boolean} True if the selection was handled, including cancellation by the controller.
 */
function openVueSfcDocument(controller, commandObj, nodeData) {
    const fileName = nodeData?.userData?.filename;
    if (typeof fileName !== 'string' || !fileName.toLowerCase().endsWith('.vue')) {
        return false;
    }

    if (!nodeData.uniqueKey.startsWith(`${controller.rootNavigatorNodeKey}:`)) {
        return false;
    }

    if (controller.beforeDocumentOpen(commandObj, nodeData) === false) {
        return true;
    }

    $.oc.editor.application.openTab({
        key: nodeData.uniqueKey,
        label: nodeData.label,
        icon: nodeData.icon,
        component: 'ratmd-laika-sfc-editor',
        componentData: {
            key: controller.extractDocumentUniqueKeyFromNodeKey(nodeData.uniqueKey),
            namespace: controller.editorNamespace,
            documentType: controller.documentType
        }
    });

    return true;
}

export class LaikaDocumentControllerPage extends DocumentControllerPage {
    /**
     * Initialize the page controller and display Vue filenames in the navigator.
     * @param {Object} editorExtension CMS editor extension.
     * @returns {LaikaDocumentControllerPage}
     */
    constructor(editorExtension) {
        super(editorExtension);

        this.useVueFilenamesAsNavigatorTitles();
    }

    /**
     * Show filenames for Vue pages and preserve the titles of native CMS pages.
     * @returns {void}
     */
    useVueFilenamesAsNavigatorTitles() {
        const pagesNode = this.rootNavigatorNodeSafe;

        if (!pagesNode) {
            return;
        }

        treeviewUtils.getFlattenNodes(pagesNode.nodes).forEach(node => {
            const fileName = node?.userData?.filename;

            if (typeof fileName !== 'string' || !fileName.toLowerCase().endsWith('.vue')) {
                return;
            }

            node.label = fileName;
            node.userData.title = fileName;
        });
    }

    /**
     * Restore Vue page filenames after October refreshes the navigator.
     * @param {Object} commandObj
     * @returns {void}
     */
    onNavigatorNodesUpdated(commandObj) {
        super.onNavigatorNodesUpdated(commandObj);
        this.useVueFilenamesAsNavigatorTitles();
    }

    /**
     * Open a new Vue page in the Laika editor.
     * @param {Object} commandObj
     * @param {Object} payload Additional data supplied by the editor.
     * @returns {void}
     */
    onCreateDocument(commandObj, payload) {
        openNewTemplateDocument(this, commandObj, payload);
    }

    /**
     * Open Vue templates in Laika and delegate other selections to October.
     * @param {Object} commandObj
     * @param {Object} nodeData Navigator node selected by the user.
     * @returns {void}
     */
    onNavigatorNodeSelected(commandObj, nodeData) {
        if (!openVueSfcDocument(this, commandObj, nodeData)) {
            super.onNavigatorNodeSelected(commandObj, nodeData);
        }
    }
}

export class LaikaDocumentControllerLayout extends DocumentControllerLayout {
    /**
     * Open a new Vue layout in the Laika editor.
     * @param {Object} commandObj
     * @param {Object} payload Additional data supplied by the editor.
     * @returns {void}
     */
    onCreateDocument(commandObj, payload) {
        openNewTemplateDocument(this, commandObj, payload);
    }

    /**
     * Open Vue templates in Laika and delegate other selections to October.
     * @param {Object} commandObj
     * @param {Object} nodeData Navigator node selected by the user.
     * @returns {void}
     */
    onNavigatorNodeSelected(commandObj, nodeData) {
        if (!openVueSfcDocument(this, commandObj, nodeData)) {
            super.onNavigatorNodeSelected(commandObj, nodeData);
        }
    }
}

export class LaikaDocumentControllerPartial extends DocumentControllerPartial {
    /**
     * Open a new Vue partial in the Laika editor.
     * @param {Object} commandObj
     * @param {Object} payload Additional data supplied by the editor.
     * @returns {void}
     */
    onCreateDocument(commandObj, payload) {
        openNewTemplateDocument(this, commandObj, payload);
    }

    /**
     * Open Vue templates in Laika and delegate other selections to October.
     * @param {Object} commandObj
     * @param {Object} nodeData Navigator node selected by the user.
     * @returns {void}
     */
    onNavigatorNodeSelected(commandObj, nodeData) {
        if (!openVueSfcDocument(this, commandObj, nodeData)) {
            super.onNavigatorNodeSelected(commandObj, nodeData);
        }
    }
}

class DocumentControllerTextAsset extends DocumentControllerBase {
    /**
     * Identify the editor used for text assets.
     * @returns {string}
     */
    get vueEditorComponentName() {
        return 'cms-editor-component-asset-editor';
    }

    /**
     * Allow only editable text assets to open in the editor.
     * @param {Object} commandObj
     * @param {Object} nodeData Navigator node selected by the user.
     * @returns {boolean}
     */
    beforeDocumentOpen(commandObj, nodeData) {
        return nodeData?.userData?.isEditable === true;
    }
}

export class DocumentControllerResource extends DocumentControllerTextAsset {
    /**
     * Identify the document type handled by this controller.
     * @returns {string}
     */
    get documentType() {
        return 'laika-resource';
    }
}

export class DocumentControllerType extends DocumentControllerTextAsset {
    /**
     * Identify the document type handled by this controller.
     * @returns {string}
     */
    get documentType() {
        return 'laika-type';
    }
}

export class DocumentControllerComponent extends DocumentControllerBase {
    /**
     * Identify the document type handled by this controller.
     * @returns {string}
     */
    get documentType() {
        return 'vue-component';
    }

    /**
     * Identify the Laika editor used for Vue components.
     * @returns {string}
     */
    get vueEditorComponentName() {
        return 'ratmd-laika-sfc-editor';
    }

    /**
     * Listen for navigator updates that invalidate the component list.
     * @returns {void}
     */
    initListeners() {
        this.on('ratmd.laika:navigator-nodes-updated', this.onNavigatorNodesUpdated);
    }

    /**
     * Cache component filenames from the navigator or the initial extension data.
     * @returns {string[]}
     */
    getAllComponentFilenames() {
        if (this.cachedComponentList) {
            return this.cachedComponentList;
        }

        const componentsNavigatorNode = treeviewUtils.findNodeByKeyInSections(
            this.parentExtension.state.navigatorSections,
            'ratmd.laika:vue-component'
        );

        let componentList = [];
        if (componentsNavigatorNode) {
            componentList = treeviewUtils
                .getFlattenNodes(componentsNavigatorNode.nodes)
                .map(componentNode => {
                    return componentNode.userData.filename;
                });
        } else {
            componentList = this.parentExtension.state.customData.components;
        }

        this.cachedComponentList = componentList;

        return componentList;
    }

    /**
     * Clear the cached filenames after the navigator changes.
     * @returns {void}
     */
    onNavigatorNodesUpdated() {
        this.cachedComponentList = null;
    }
}

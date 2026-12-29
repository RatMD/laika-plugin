const key = 'ratmd.laika.editor';
const defaults = { small: 240, large: 400, source: false };

/**
 * Read the editor preferences or fall back to the default widths and view.
 * @returns {EditorSettings}
 */
export function editorSettings() {
    try {
        const { small, large, source } = JSON.parse(localStorage.getItem(key) || '{}');
        if (Number.isSafeInteger(small) && Number.isSafeInteger(large) && small >= 100 && large > small) {
            return { small, large, source: source === true };
        }
    } catch {
        // Keep the editor usable when browser storage is unavailable.
    }
    return { ...defaults };
}

/**
 * Save the editor preferences in the current browser.
 * @param {EditorSettings} settings
 * @returns {void}
 */
export function saveEditorSettings(settings) {
    localStorage.setItem(key, JSON.stringify(settings));
}

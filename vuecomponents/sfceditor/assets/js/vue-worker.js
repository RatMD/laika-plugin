/**
 * Extend the Monaco TypeScript worker to recognize Vue template and style references.
 * @param {Function} TypeScriptWorker Base worker constructor supplied by Monaco.
 * @returns {Function} Vue-aware worker constructor.
 */
self.customTSWorkerFactory = TypeScriptWorker => class VueWorker extends TypeScriptWorker {
    /**
     * Invalidate cached diagnostics when the script or its Vue references change.
     * @param {string} file Script URI.
     * @returns {string}
     */
    getScriptVersion(file) {
        const usage = this.getExtraLibs()[file + '.usage.d.ts'];
        const version = super.getScriptVersion(file);

        return usage ? version + ':' + usage.version : version;
    }

    /**
     * Append Vue references to the worker snapshot without changing the editable source.
     * @param {string} file Script URI.
     * @returns {import('typescript').IScriptSnapshot|undefined}
     */
    getScriptSnapshot(file) {
        const snapshot = super.getScriptSnapshot(file);
        const usage = this.getExtraLibs()[file + '.usage.d.ts'];
        const ts = self.ts;

        if (!usage || !snapshot || !ts?.createSourceFile) {
            return snapshot;
        }

        const names = new Set(JSON.parse(usage.content.slice(2)));
        if (!names.size) {
            return snapshot;
        }

        const text = snapshot.getText(0, snapshot.getLength());
        const source = ts.createSourceFile(file, text, ts.ScriptTarget.Latest);
        const used = new Set();

        /**
         * Record referenced declarations, including destructured bindings.
         * @param {import('typescript').BindingName|undefined} name
         * @returns {void}
         */
        function collect(name) {
            if (!name) {
                return;
            }

            if (ts.isIdentifier(name) && names.has(name.text)) {
                used.add(name.text);
            }

            if (ts.isBindingPattern(name)) {
                for (const part of name.elements) {
                    collect(part.name);
                }
            }
        }

        for (const statement of source.statements) {
            if (ts.isImportDeclaration(statement)) {
                const clause = statement.importClause;
                if (!clause || clause.isTypeOnly) {
                    continue;
                }

                collect(clause.name);

                const bindings = clause.namedBindings;
                if (!bindings) {
                    continue;
                }

                if (ts.isNamespaceImport(bindings)) {
                    collect(bindings.name);
                } else {
                    for (const item of bindings.elements) {
                        if (!item.isTypeOnly) {
                            collect(item.name);
                        }
                    }
                }
            } else if (ts.isVariableStatement(statement)) {
                for (const variable of statement.declarationList.declarations) {
                    collect(variable.name);
                }
            } else if (ts.isFunctionDeclaration(statement) || ts.isClassDeclaration(statement)) {
                collect(statement.name);
            }
        }

        // Appending leaves all real source offsets intact for hover, errors and completion.
        if (!used.size) {
            return snapshot;
        }

        return ts.ScriptSnapshot.fromString(text + '\n;void [' + [...used].join(', ') + '];');
    }
};

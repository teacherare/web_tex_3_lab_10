(() => {
    const initialize = root => {
        const form = root.closest('form');
        const modal = root.querySelector('[data-ai-modal]');
        const analyzeButton = root.querySelector('[data-ai-analyze]');
        const analyzeLabel = root.querySelector('[data-ai-analyze-label]');
        const spinner = root.querySelector('[data-ai-spinner]');
        const modalStatus = root.querySelector('[data-ai-modal-status]');
        const formStatus = root.querySelector('[data-ai-form-status]');
        const resultContainer = root.querySelector('[data-ai-results-container]');
        const resultBody = root.querySelector('[data-ai-results]');
        const recordSelectorContainer = root.querySelector('[data-ai-record-selector-container]');
        const recordSelector = root.querySelector('[data-ai-record-selector]');
        const privacyConsent = root.querySelector('[data-ai-privacy-consent]');
        const selectAllButton = root.querySelector('[data-ai-select-all]');
        const applyButton = root.querySelector('[data-ai-apply]');

        if (!form || !modal || !analyzeButton || !analyzeLabel || !spinner || !formStatus ||
            !modalStatus || !resultContainer || !resultBody || !recordSelectorContainer ||
            !recordSelector || !privacyConsent || !selectAllButton || !applyButton) {
            return;
        }

        let fields;

        try {
            fields = JSON.parse(root.dataset.aiFields);
        } catch {
            showStatus(formStatus, root.dataset.aiMsgInvalid || 'The AI returned an invalid response.', true);

            return;
        }

        if (!fields || typeof fields !== 'object' || Array.isArray(fields)) {
            showStatus(formStatus, root.dataset.aiMsgInvalid || 'The AI returned an invalid response.', true);

            return;
        }

        const sourceTabs = [...root.querySelectorAll('[data-ai-source-tab]')];
        const sourcePanels = [...root.querySelectorAll('[data-ai-source-panel]')];
        const messages = {
            failed: root.dataset.aiMsgFailed,
            invalid: root.dataset.aiMsgInvalid,
            empty: root.dataset.aiMsgEmpty,
            select: root.dataset.aiMsgSelect,
            confirm: root.dataset.aiMsgConfirm,
            review: root.dataset.aiMsgReview,
            loading: root.dataset.aiMsgLoading,
            fileSelected: root.dataset.aiMsgFileSelected,
            fileSize: root.dataset.aiMsgFileSize,
            preview: root.dataset.aiMsgPreview,
            textRequired: root.dataset.aiMsgTextRequired,
            imageRequired: root.dataset.aiMsgImageRequired,
            pdfRequired: root.dataset.aiMsgPdfRequired,
            urlRequired: root.dataset.aiMsgUrlRequired,
            notSpecified: root.dataset.aiMsgNotSpecified,
            notIdentified: root.dataset.aiMsgNotIdentified,
            consentRequired: root.dataset.aiMsgConsentRequired,
            record: root.dataset.aiMsgRecord,
        };
        let busy = false;
        let previewUrl = null;
        let resultEntries = [];
        let resultRecords = [];

        const showStatus = (element, message, isError = false) => {
            element.textContent = message || '';
            element.classList.toggle('text-danger', isError);
            element.classList.toggle('text-success', !isError && Boolean(message));
        };

        const currentSource = () => sourceTabs.find(tab => tab.classList.contains('active'))?.dataset.aiSourceTab;

        const resetResults = () => {
            resultBody.replaceChildren();
            resultEntries = [];
            resultRecords = [];
            recordSelector.replaceChildren();
            recordSelectorContainer.hidden = true;
            resultContainer.hidden = true;
            selectAllButton.disabled = true;
            applyButton.disabled = true;
            showStatus(modalStatus, '');
        };

        sourceTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                if (busy) return;

                sourceTabs.forEach(item => {
                    const selected = item === tab;
                    item.classList.toggle('active', selected);
                    item.setAttribute('aria-selected', selected ? 'true' : 'false');
                });

                sourcePanels.forEach(panel => {
                    panel.hidden = panel.dataset.aiSourcePanel !== tab.dataset.aiSourceTab;
                });

                resetResults();
            });
        });

        const formatFileSize = bytes => {
            if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`;

            return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
        };

        root.querySelectorAll('[data-ai-file-input]').forEach(input => {
            input.addEventListener('change', () => {
                const kind = input.dataset.aiFileInput;
                const details = root.querySelector(`[data-ai-file-details="${kind}"]`);
                const imagePreview = root.querySelector('[data-ai-image-preview]');
                const file = input.files?.[0];

                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                    previewUrl = null;
                }

                if (imagePreview) {
                    imagePreview.hidden = true;
                    imagePreview.removeAttribute('src');
                }

                if (!details) return;

                details.hidden = !file;
                details.textContent = '';

                if (!file) return;

                if (file.size > 10 * 1024 * 1024) {
                    input.value = '';
                    details.hidden = false;
                    details.textContent = messages.fileSize;
                    showStatus(modalStatus, messages.fileSize, true);

                    return;
                }

                details.textContent = `${messages.fileSelected} ${file.name} (${formatFileSize(file.size)})`;

                if (kind === 'image' && imagePreview) {
                    previewUrl = URL.createObjectURL(file);
                    imagePreview.src = previewUrl;
                    imagePreview.alt = messages.preview;
                    imagePreview.hidden = false;
                }

                showStatus(modalStatus, '');
                resetResults();
            });
        });

        const isRadioNodeList = control => control instanceof RadioNodeList;

        const valueOf = control => {
            if (control instanceof HTMLInputElement ||
                control instanceof HTMLSelectElement ||
                control instanceof HTMLTextAreaElement) {
                if (control instanceof HTMLInputElement && control.type === 'checkbox') {
                    return control.checked;
                }

                return control.value;
            }

            if (isRadioNodeList(control)) {
                const checkbox = [...control].find(item => item instanceof HTMLInputElement && item.type === 'checkbox');

                return checkbox ? checkbox.checked : control.value;
            }

            return '';
        };

        const canApplyValue = (field, control, value) => {
            if (!control) return false;

            if (field === 'is_current' && isRadioNodeList(control)) {
                return typeof value === 'boolean';
            }

            if (typeof value !== 'string' && typeof value !== 'number') return false;
            if (typeof value === 'string' && value.trim() === '') return false;

            if (control instanceof HTMLSelectElement) {
                const option = [...control.options].find(item => item.value === String(value));

                return Boolean(option && !option.hasAttribute('data-ai-legacy-value'));
            }

            if (control instanceof HTMLInputElement && control.type === 'number') {
                if (typeof value !== 'number' || !Number.isInteger(value)) return false;

                const minimum = Number(control.min || (field === 'year' ? 1901 : 1900));
                const maximum = Number(control.max || (field === 'year' ? 2155 : 2100));

                return value >= minimum && value <= maximum;
            }

            if (control instanceof HTMLInputElement && control.type === 'date') {
                if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;

                const date = new Date(`${value}T00:00:00Z`);

                return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value;
            }

            return typeof value === 'string';
        };

        const updateApplyButtons = () => {
            const selectable = resultEntries.filter(entry => !entry.checkbox.disabled);
            const selected = selectable.some(entry => entry.checkbox.checked);

            selectAllButton.disabled = busy || selectable.length === 0;
            applyButton.disabled = busy || !selected;
        };

        const resolveControl = field => {
            const name = field.startsWith('translations.uz.')
                ? `translations[uz][${field.slice('translations.uz.'.length)}]`
                : field;

            return form.elements.namedItem(name);
        };

        const valueForField = (record, field) => field.split('.').reduce(
            (value, key) => value && typeof value === 'object' ? value[key] : undefined,
            record,
        );

        const renderRecord = data => {
            resultBody.replaceChildren();
            resultEntries = [];

            Object.entries(fields).forEach(([field, label]) => {
                const control = resolveControl(field);
                const value = valueForField(data, field) ?? null;
                const row = document.createElement('tr');
                const labelCell = document.createElement('th');
                const existingCell = document.createElement('td');
                const detectedCell = document.createElement('td');
                const selectCell = document.createElement('td');
                const checkbox = document.createElement('input');

                labelCell.scope = 'row';
                labelCell.textContent = label;
                const existingValue = valueOf(control);
                existingCell.textContent = typeof existingValue === 'boolean'
                    ? String(existingValue)
                    : String(existingValue).trim() || messages.notSpecified;
                detectedCell.textContent = value === null || value === undefined || value === ''
                    ? messages.notIdentified
                    : String(value);

                checkbox.type = 'checkbox';
                checkbox.className = 'form-check-input';
                checkbox.disabled = !canApplyValue(field, control, value);
                checkbox.setAttribute('aria-label', `${label}: ${messages.select}`);
                checkbox.addEventListener('change', updateApplyButtons);

                selectCell.append(checkbox);
                row.append(labelCell, existingCell, detectedCell, selectCell);
                resultBody.append(row);

                resultEntries.push({ field, control, value, checkbox });
            });

            updateApplyButtons();

            if (!resultEntries.some(entry => !entry.checkbox.disabled)) {
                showStatus(modalStatus, messages.empty);
            } else {
                showStatus(modalStatus, messages.review);
            }
        };

        const recordSummary = (record, index) => {
            const summaryFields = ['title', 'subject_name', 'institution', 'organization', 'level'];
            const summaryField = summaryFields.find(field => typeof record[field] === 'string' && record[field].trim());
            const summary = summaryField ? `: ${record[summaryField].trim()}` : '';

            return `${messages.record} ${index + 1}${summary}`;
        };

        const renderResults = data => {
            resultRecords = Array.isArray(data)
                ? data
                : Array.isArray(data.records)
                    ? data.records
                    : [data];
            resultRecords = resultRecords.filter(record => record && typeof record === 'object' && !Array.isArray(record));

            if (resultRecords.length === 0) {
                showStatus(modalStatus, messages.empty);
                return;
            }

            recordSelector.replaceChildren();
            recordSelectorContainer.hidden = resultRecords.length < 2;
            resultRecords.forEach((record, index) => {
                const option = document.createElement('option');
                option.value = String(index);
                option.textContent = recordSummary(record, index);
                recordSelector.append(option);
            });
            recordSelector.value = '0';
            resultContainer.hidden = false;
            renderRecord(resultRecords[0]);
        };

        const setBusy = value => {
            busy = value;
            analyzeButton.disabled = value;
            spinner.hidden = !value;
            analyzeLabel.textContent = value ? messages.loading : analyzeLabel.dataset.defaultText;
            sourceTabs.forEach(tab => {
                tab.disabled = value;
            });
            root.querySelectorAll('[data-ai-text-input], [data-ai-file-input], [data-ai-url-input]')
                .forEach(input => {
                    input.disabled = value;
                });
            privacyConsent.disabled = value;
            updateApplyButtons();
        };

        analyzeLabel.dataset.defaultText = analyzeLabel.textContent;

        analyzeButton.addEventListener('click', async () => {
            if (busy) return;

            const source = currentSource();
            const formData = new FormData();
            formData.set('source', source || '');

            if (source === 'text') {
                const textInput = root.querySelector('[data-ai-text-input]');

                if (!textInput?.value.trim()) {
                    showStatus(modalStatus, messages.textRequired, true);

                    return;
                }

                formData.set('text', textInput.value);
            } else if (source === 'image' || source === 'pdf') {
                const fileInput = root.querySelector(`[data-ai-file-input="${source}"]`);
                const file = fileInput?.files?.[0];

                if (!file) {
                    showStatus(modalStatus, source === 'image' ? messages.imageRequired : messages.pdfRequired, true);

                    return;
                }

                if (file.size > 10 * 1024 * 1024) {
                    showStatus(modalStatus, messages.fileSize, true);

                    return;
                }

                formData.set('file', file);
            } else if (source === 'url') {
                const urlInput = root.querySelector('[data-ai-url-input]');
                const url = urlInput?.value.trim();

                if (!url) {
                    showStatus(modalStatus, messages.urlRequired, true);

                    return;
                }

                formData.set('url', url);
            } else {
                showStatus(modalStatus, messages.failed, true);

                return;
            }

            if (!privacyConsent.checked) {
                showStatus(modalStatus, messages.consentRequired, true);

                return;
            }

            formData.set('privacy_consent', '1');
            const csrfToken = form.querySelector('input[name="_token"]')?.value;

            if (!csrfToken) {
                showStatus(modalStatus, messages.failed, true);

                return;
            }

            resetResults();
            showStatus(modalStatus, messages.loading);
            setBusy(true);

            try {
                const response = await fetch(root.dataset.aiUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: formData,
                });
                let responseData;

                try {
                    responseData = await response.json();
                } catch {
                    throw new Error(messages.failed);
                }

                if (!response.ok) {
                    const validationMessage = responseData?.errors
                        ? Object.values(responseData.errors).flat().find(message => typeof message === 'string')
                        : null;

                    throw new Error(
                        (typeof responseData?.message === 'string' && responseData.message) ||
                        validationMessage ||
                        messages.failed,
                    );
                }

                if (!responseData?.data || typeof responseData.data !== 'object') {
                    throw new Error(messages.invalid);
                }

                renderResults(responseData.data);
            } catch (error) {
                showStatus(modalStatus, error instanceof Error ? error.message : messages.failed, true);
            } finally {
                setBusy(false);
            }
        });

        selectAllButton.addEventListener('click', () => {
            resultEntries
                .filter(entry => !entry.checkbox.disabled)
                .forEach(entry => {
                    entry.checkbox.checked = true;
                });

            updateApplyButtons();
        });

        recordSelector.addEventListener('change', () => {
            const index = Number.parseInt(recordSelector.value, 10);

            if (Number.isInteger(index) && resultRecords[index]) {
                renderRecord(resultRecords[index]);
            }
        });

        applyButton.addEventListener('click', () => {
            const selected = resultEntries.filter(entry => entry.checkbox.checked && !entry.checkbox.disabled);

            if (selected.length === 0) {
                showStatus(modalStatus, messages.select, true);

                return;
            }

            const hasExistingValues = selected.some(entry => {
                const existing = valueOf(entry.control);

                return typeof existing === 'boolean' ? existing : String(existing).trim() !== '';
            });

            if (hasExistingValues && !window.confirm(messages.confirm)) return;

            selected.forEach(entry => {
                if (entry.field === 'is_current' && isRadioNodeList(entry.control)) {
                    const checkbox = [...entry.control].find(item => item instanceof HTMLInputElement && item.type === 'checkbox');

                    if (checkbox) {
                        checkbox.checked = entry.value;
                        checkbox.dispatchEvent(new Event('input', { bubbles: true }));
                        checkbox.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    return;
                }

                entry.control.value = String(entry.value);
                entry.control.dispatchEvent(new Event('input', { bubbles: true }));
                entry.control.dispatchEvent(new Event('change', { bubbles: true }));
            });

            showStatus(formStatus, messages.review);
            bootstrap.Modal.getOrCreateInstance(modal).hide();
        });

        modal.addEventListener('keydown', event => {
            if (event.key === 'Enter' && event.target instanceof HTMLInputElement && event.target.type === 'url') {
                event.preventDefault();
                analyzeButton.click();
            }
        });

        modal.addEventListener('hidden.bs.modal', () => {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            const imagePreview = root.querySelector('[data-ai-image-preview]');

            if (imagePreview) {
                imagePreview.hidden = true;
                imagePreview.removeAttribute('src');
            }

            root.querySelectorAll('[data-ai-file-input]').forEach(input => {
                input.value = '';
            });
            root.querySelectorAll('[data-ai-file-details]').forEach(details => {
                details.textContent = '';
                details.hidden = true;
            });

            const textInput = root.querySelector('[data-ai-text-input]');
            const urlInput = root.querySelector('[data-ai-url-input]');

            if (textInput) textInput.value = '';
            if (urlInput) urlInput.value = '';
            privacyConsent.checked = false;

            sourceTabs.forEach((tab, index) => {
                const selected = index === 0;
                tab.classList.toggle('active', selected);
                tab.setAttribute('aria-selected', selected ? 'true' : 'false');
            });
            sourcePanels.forEach((panel, index) => {
                panel.hidden = index !== 0;
            });
            resetResults();
        });
    };

    document.querySelectorAll('[data-ai-autofill]').forEach(initialize);
})();

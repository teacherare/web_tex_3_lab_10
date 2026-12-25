<div
    class="mb-3 text-end"
    data-ai-autofill
    data-ai-url="{{ $url }}"
    data-ai-fields='@json($fields)'
    data-ai-msg-failed="{{ __('Analysis failed.') }}"
    data-ai-msg-invalid="{{ __('The AI returned an invalid response.') }}"
    data-ai-msg-empty="{{ __('No values could be confidently identified.') }}"
    data-ai-msg-select="{{ __('Please select at least one field.') }}"
    data-ai-msg-confirm="{{ __('Replace existing values in the selected fields?') }}"
    data-ai-msg-review="{{ __('Review the filled fields before saving.') }}"
    data-ai-msg-loading="{{ __('Analyzing...') }}"
    data-ai-msg-file-selected="{{ __('Selected file:') }}"
    data-ai-msg-file-size="{{ __('The file must not exceed 10 MB.') }}"
    data-ai-msg-preview="{{ __('Image preview') }}"
    data-ai-msg-not-specified="{{ __('Not specified') }}"
    data-ai-msg-not-identified="{{ __('Not identified') }}"
    data-ai-msg-text-required="{{ __('Please enter text to analyze.') }}"
    data-ai-msg-image-required="{{ __('Please choose an image file.') }}"
    data-ai-msg-pdf-required="{{ __('Please choose a PDF file.') }}"
    data-ai-msg-url-required="{{ __('Please enter a web page URL.') }}"
    data-ai-msg-consent-required="{{ __('Please confirm that this material may be sent to an external AI service.') }}"
    data-ai-msg-record="{{ __('Record') }}">
    <button
        type="button"
        class="btn btn-outline-primary"
        data-bs-toggle="modal"
        data-bs-target="#{{ $modalId }}">
        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="me-1">
            <path d="M12 2.5 14 9l6.5 2-6.5 2-2 6.5L10 13l-6.5-2L10 9l2-6.5Zm7.5 13.5.9 2.6L23 19.5l-2.6.9-.9 2.6-.9-2.6-2.6-.9 2.6-.9.9-2.6Z"/>
        </svg>
        {{ __('Fill with AI') }}
    </button>
    <div class="small text-start mt-2" role="status" aria-live="polite" data-ai-form-status></div>

    <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}-title" aria-hidden="true" data-ai-modal>
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content text-start">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="{{ $modalId }}-title">{{ $title }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Cancel') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="nav nav-tabs" role="tablist" aria-label="{{ __('Source material') }}">
                        @foreach (['text' => __('Text'), 'image' => __('Image'), 'pdf' => __('PDF document'), 'url' => __('Web page')] as $source => $label)
                            <button
                                type="button"
                                class="nav-link {{ $loop->first ? 'active' : '' }}"
                                role="tab"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                data-ai-source-tab="{{ $source }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>

                    <div class="pt-3">
                        <div data-ai-source-panel="text">
                            <label class="form-label" for="{{ $modalId }}-text">{{ __('Source material') }}</label>
                            <textarea
                                id="{{ $modalId }}-text"
                                class="form-control"
                                rows="7"
                                data-ai-text-input
                                placeholder="{{ $placeholder }}"></textarea>
                        </div>

                        <div data-ai-source-panel="image" hidden>
                            <label class="form-label" for="{{ $modalId }}-image">{{ __('Choose an image file') }}</label>
                            <input
                                id="{{ $modalId }}-image"
                                type="file"
                                class="form-control"
                                accept=".jpg,.jpeg,.png,.webp"
                                data-ai-file-input="image">
                            <div class="form-text" data-ai-file-details="image" hidden></div>
                            <img
                                class="img-thumbnail mt-2"
                                style="max-height: 16rem;"
                                alt="{{ __('Image preview') }}"
                                data-ai-image-preview
                                hidden>
                        </div>

                        <div data-ai-source-panel="pdf" hidden>
                            <label class="form-label" for="{{ $modalId }}-pdf">{{ __('Choose a PDF file') }}</label>
                            <input
                                id="{{ $modalId }}-pdf"
                                type="file"
                                class="form-control"
                                accept=".pdf,application/pdf"
                                data-ai-file-input="pdf">
                            <div class="form-text mt-2" data-ai-file-details="pdf" hidden></div>
                        </div>

                        <div data-ai-source-panel="url" hidden>
                            <label class="form-label" for="{{ $modalId }}-url">{{ __('Web page URL') }}</label>
                            <input
                                id="{{ $modalId }}-url"
                                type="url"
                                class="form-control"
                                maxlength="2048"
                                autocomplete="url"
                                data-ai-url-input
                                placeholder="https://...">
                        </div>
                    </div>

                    <div class="alert alert-warning mt-3 mb-0" role="note">
                        <p class="mb-2">{{ __('The selected content will be sent to an external AI service. Do not send confidential or unnecessary personal information.') }}</p>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" value="1" id="{{ $modalId }}-privacy-consent" data-ai-privacy-consent>
                            <label class="form-check-label" for="{{ $modalId }}-privacy-consent">
                                {{ __('I confirm that I am authorized to send this content to the external AI service.') }}
                            </label>
                        </div>
                    </div>

                    <div class="small mt-3" role="status" aria-live="polite" data-ai-modal-status></div>

                    <div class="mt-4" data-ai-results-container hidden>
                        <div class="mb-3" data-ai-record-selector-container hidden>
                            <label class="form-label" for="{{ $modalId }}-record-selector">{{ __('Select a record') }}</label>
                            <select class="form-select" id="{{ $modalId }}-record-selector" data-ai-record-selector></select>
                        </div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <h3 class="h6 mb-0">{{ __('AI-detected value') }}</h3>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-ai-select-all disabled>{{ __('Select all') }}</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle">
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('Field') }}</th>
                                        <th scope="col">{{ __('Existing value') }}</th>
                                        <th scope="col">{{ __('AI-detected value') }}</th>
                                        <th scope="col">{{ __('Select') }}</th>
                                    </tr>
                                </thead>
                                <tbody data-ai-results></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-primary" data-ai-analyze>
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" data-ai-spinner hidden></span>
                        <span data-ai-analyze-label>{{ __('Analyze') }}</span>
                    </button>
                    <button type="button" class="btn btn-success" data-ai-apply disabled>{{ __('Apply selected fields') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('js/ai-form-autofill.js') }}" defer></script>

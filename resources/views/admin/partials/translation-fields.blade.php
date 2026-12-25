<div class="col-12 mt-3">
    <h5 class="border-bottom pb-2">O‘zbekcha (UZ)</h5>
    <p class="small text-muted">{{ __('Leave translations blank to display the original text.') }}</p>
</div>
@foreach ($fields as $field => [$label, $control])
    <div class="col-12">
        <label class="form-label" for="translation-uz-{{ $field }}">{{ __($label) }} (UZ)</label>
        @if ($control === 'textarea')
            <textarea class="form-control" rows="5" id="translation-uz-{{ $field }}"
                      name="translations[uz][{{ $field }}]">{{ old('translations.uz.'.$field, data_get($record, 'translations.uz.'.$field)) }}</textarea>
        @else
            <input type="text" class="form-control" id="translation-uz-{{ $field }}"
                   name="translations[uz][{{ $field }}]"
                   value="{{ old('translations.uz.'.$field, data_get($record, 'translations.uz.'.$field)) }}">
        @endif
        @error('translations.uz.'.$field)
            <div class="text-danger small">{{ __($message) }}</div>
        @enderror
    </div>
@endforeach

@if (!empty($automaticFields) && auth()->user()?->role === 'admin')
    <div class="col-12 mb-3"
         data-translation-url="{{ route('admin.translation.translate') }}"
        data-msg-empty="{{ __('Enter text to translate first.') }}"
        data-msg-confirm="{{ __('Replace the existing translations in the target fields?') }}"
        data-msg-loading="{{ __('Translating...') }}"
        data-msg-failed="{{ __('Translation failed.') }}"
        data-msg-invalid="{{ __('Invalid translation response.') }}"
        data-msg-changed="{{ __('Fields were changed. Please translate again.') }}"
        data-msg-review="{{ __('Review the translations before saving.') }}"
        data-msg-excluded="{{ __('Automatic translation is disabled for family information.') }}"
         data-translation-fields="{{ implode(',', $automaticFields) }}"
         @if (!empty($excludeCategory)) data-translation-exclude-category="{{ $excludeCategory }}" @endif>
        <button type="button" class="btn btn-outline-primary" data-translate-source="en">{{ __('Translate to UZ') }}</button>
        <button type="button" class="btn btn-outline-success" data-translate-source="uz">{{ __('Translate to EN') }}</button>
        <div class="small mt-2" data-translation-status role="status"></div>
        <small class="text-muted">{{ __('Do not send personal or confidential information.') }}</small>
    </div>
    <script src="{{ asset('js/translation.js') }}" defer></script>
@else
    <div class="col-12"><small class="text-muted">{{ __('Enter translations manually to protect personal information.') }}</small></div>
@endif

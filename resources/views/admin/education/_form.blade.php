@include('admin.partials.ai-autofill-modal', [
    'modalId' => 'education-ai-autofill-modal',
    'url' => route('admin.ai-autofill.extract', 'education'),
    'title' => __('AI-assisted education autofill'),
    'placeholder' => __('Paste education details here'),
    'fields' => [
        'level' => __('Level'),
        'institution' => __('Institution'),
        'speciality' => __('Speciality / field'),
        'start_year' => __('Start year'),
        'end_year' => __('End year'),
        'description' => __('Description'),
        'translations.uz.institution' => __('Institution (UZ)'),
        'translations.uz.speciality' => __('Speciality / field (UZ)'),
        'translations.uz.description' => __('Description (UZ)'),
    ],
])

<div class="row g-3">
    <div class="col-md-4">
        <label for="education_level" class="form-label">{{ __('Level') }}</label>
        <input
            type="text"
            name="level"
            id="education_level"
            list="education_levels"
            class="form-control"
            value="{{ old('level', $education->level ?? '') }}"
            placeholder="{{ __('Choose or enter a level') }}">
        <datalist id="education_levels">
            <option value="School"></option>
            <option value="College"></option>
            <option value="Bachelor"></option>
            <option value="Master"></option>
            <option value="PhD"></option>
            <option value="Training course"></option>
            <option value="Professional development"></option>
            <option value="Certificate program"></option>
        </datalist>
        <div class="form-text">{{ __('Select a suggested value or enter another education/training level.') }}</div>
    </div>

    <div class="col-md-8">
        <label class="form-label">{{ __('Institution') }}</label>
        <input type="text" name="institution" class="form-control" value="{{ old('institution', $education->institution ?? '') }}">
    </div>

    <div class="col-md-6">
        <label class="form-label">{{ __('Speciality / field') }}</label>
        <input type="text" name="speciality" class="form-control" value="{{ old('speciality', $education->speciality ?? '') }}">
    </div>

    <div class="col-md-3">
        <label class="form-label">{{ __('Start year') }}</label>
        <input type="number" name="start_year" class="form-control" value="{{ old('start_year', $education->start_year ?? '') }}">
    </div>

    <div class="col-md-3">
        <label class="form-label">{{ __('End year') }}</label>
        <input type="number" name="end_year" class="form-control" value="{{ old('end_year', $education->end_year ?? '') }}">
    </div>

    <div class="col-12">
        <label class="form-label">{{ __('Description') }}</label>
        <textarea name="description" rows="5" class="form-control">{{ old('description', $education->description ?? '') }}</textarea>
    </div>
    <div class="col-12 mt-3">
        <h5 class="border-bottom pb-2">
            <span class="fi fi-uz"></span> O‘zbekcha (UZ)
        </h5>
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">{{ __('Institution (UZ)') }}</label>
        <input type="text" class="form-control"
            name="translations[uz][institution]"
            value="{{ old('translations.uz.institution',
            data_get($education ?? null, 'translations.uz.institution')) }}">
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">{{ __('Speciality (UZ)') }}</label>
        <input type="text" class="form-control"
            name="translations[uz][speciality]"
            value="{{ old('translations.uz.speciality',
            data_get($education ?? null, 'translations.uz.speciality')) }}">
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">{{ __('Description (UZ)') }}</label>
        <textarea class="form-control" rows="5"
            name="translations[uz][description]">{{ old('translations.uz.description',
            data_get($education ?? null, 'translations.uz.description')) }}</textarea>
    </div>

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
        data-translation-fields="institution,speciality,description">

        <button type="button" class="btn btn-outline-primary"
            data-translate-source="en">
            {{ __('Translate to UZ') }}
        </button>

        <button type="button" class="btn btn-outline-success"
            data-translate-source="uz">
            {{ __('Translate to EN') }}
        </button>

        <div class="small mt-2" data-translation-status
            role="status"></div>

        <small class="text-muted">
            {{ __('Do not send personal or confidential information.') }}
        </small>
    </div>

    <script src="{{ asset('js/translation.js') }}" defer></script>
</div>
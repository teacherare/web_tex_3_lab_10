@php
$isCurrent = (bool) old('is_current', $experience->is_current ?? false);
@endphp

@include('admin.partials.ai-autofill-modal', [
    'modalId' => 'experience-ai-autofill-modal',
    'url' => route('admin.ai-autofill.extract', 'experience'),
    'title' => __('AI-assisted experience autofill'),
    'placeholder' => __('Paste experience details here'),
    'fields' => [
        'category' => __('Category'),
        'organization' => __('Organization (EN)'),
        'position' => __('Position (EN)'),
        'start_date' => __('Start date'),
        'end_date' => __('End date'),
        'is_current' => __('Currently working here / ongoing'),
        'description' => __('Main activities and responsibilities (EN)'),
        'translations.uz.organization' => __('Organization (UZ)'),
        'translations.uz.position' => __('Position (UZ)'),
        'translations.uz.description' => __('Description (UZ)'),
    ],
])

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">{{ __('Category') }}</label>
        <select name="category" class="form-select">
            <option value="main" @selected(old('category', $experience->category ?? 'main') === 'main')>{{ __('Main activity') }}</option>
            <option value="additional" @selected(old('category', $experience->category ?? '') === 'additional')>{{ __('Additional activity') }}</option>
        </select>
    </div>

    <div class="col-md-8">
        <label class="form-label">{{ __('Organization (EN)') }}</label>
        <input type="text" name="organization" class="form-control" value="{{ old('organization', $experience->organization ?? '') }}">
    </div>

    <div class="col-md-6">
        <label class="form-label">{{ __('Position (EN)') }}</label>
        <input type="text" name="position" class="form-control" value="{{ old('position', $experience->position ?? '') }}">
    </div>

    <div class="col-md-3">
        <label class="form-label">{{ __('Start date') }}</label>
        <input 
            type="date"
            name="start_date"
            class="form-control"
            value="{{ old('start_date',
        ($experience->start_date ?? null)?->format('Y-m-d') ?? '') }}">
    </div>

    <div class="col-md-3">
        <label for="experience_end_date" class="form-label">{{ __('End date') }}</label>
        <input
            type="date"
            name="end_date"
            id="experience_end_date"
            class="form-control"
            value="{{ old('end_date',
    ($experience->end_date ?? null)?->format('Y-m-d') ?? '') }}"
            @disabled($isCurrent)>
        <div class="form-check mt-2">
            <input type="hidden" name="is_current" value="0">
            <input
                class="form-check-input"
                type="checkbox"
                name="is_current"
                value="1"
                id="experience_is_current"
                @checked($isCurrent)>
            <label class="form-check-label" for="experience_is_current">{{ __('Currently working here / ongoing') }}</label>
        </div>
    </div>

    <div class="col-12">
        <label class="form-label">{{ __('Main activities and responsibilities (EN)') }}</label>
        <textarea name="description" rows="7" class="form-control" placeholder="{{ __('Enter each activity or responsibility on a new line') }}">{{ old('description', $experience->description ?? '') }}</textarea>
        <div class="form-text">{{ __('Enter each activity on a separate line. The public page can render these lines as a list.') }}</div>
    </div>

    @include('admin.partials.translation-fields', [
        'record' => $experience ?? null,
        'fields' => [
            'organization' => ['Organization', 'input'],
            'position' => ['Position', 'input'],
            'description' => ['Description', 'textarea'],
        ],
        'automaticFields' => ['organization', 'position', 'description'],
    ])
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const currentCheckbox = document.getElementById('experience_is_current');
        const endDate = document.getElementById('experience_end_date');

        if (!currentCheckbox || !endDate) return;

        function updateEndDateState() {
            endDate.disabled = currentCheckbox.checked;
            if (currentCheckbox.checked) {
                endDate.value = '';
            }
        }

        currentCheckbox.addEventListener('change', updateEndDateState);
        updateEndDateState();
    });
</script>
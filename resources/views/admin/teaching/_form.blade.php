@include('admin.partials.ai-autofill-modal', [
    'modalId' => 'teaching-ai-autofill-modal',
    'url' => route('admin.ai-autofill.extract', 'teaching'),
    'title' => __('AI-assisted teaching autofill'),
    'placeholder' => __('Paste teaching details here'),
    'fields' => [
        'category' => __('Category'),
        'subject_name' => __('Subject name (EN)'),
        'short_description' => __('Short description for subject card (EN)'),
        'full_description' => __('Detailed subject description (EN)'),
        'video_lessons' => __('Video lessons / video links (EN)'),
        'additional_material_links' => __('Additional material links / notes (EN)'),
        'translations.uz.subject_name' => __('Subject name (UZ)'),
        'translations.uz.short_description' => __('Short description (UZ)'),
        'translations.uz.full_description' => __('Detailed subject description (UZ)'),
        'translations.uz.video_lessons' => __('Video lessons / video links (UZ)'),
        'translations.uz.additional_material_links' => __('Additional material links / notes (UZ)'),
    ],
])

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">{{ __('Category') }}</label>
        @php $teachingCategory = old('category', $teaching->category ?? 'main'); @endphp
        <select name="category" class="form-select">
            <option value="main" @selected($teachingCategory === 'main')>{{ __('Main subject') }}</option>
            <option value="additional" @selected($teachingCategory === 'additional')>{{ __('Additional subject') }}</option>
        </select>
    </div>

    <div class="col-md-8">
        <label class="form-label">{{ __('Subject name (EN)') }}</label>
        <input type="text" name="subject_name" class="form-control" value="{{ old('subject_name', $teaching->subject_name ?? '') }}">
    </div>

    <div class="col-md-4">
        <label class="form-label">{{ __('Card image') }}</label>
        <input type="file" name="card_image" class="form-control" accept="image/*">
        @if(!empty($teaching->card_image ?? null))
            <div class="form-text">{{ __('Current image:') }} {{ $teaching->card_image }}</div>
        @endif
    </div>

    <div class="col-md-8">
        <label class="form-label">{{ __('Short description for subject card (EN)') }}</label>
        <textarea name="short_description" rows="3" class="form-control" placeholder="{{ __('Short summary shown under the subject name on the public card') }}">{{ old('short_description', $teaching->short_description ?? '') }}</textarea>
    </div>

    <div class="col-12">
        <label class="form-label">{{ __('Detailed subject description (EN)') }}</label>
        <textarea name="full_description" rows="5" class="form-control" placeholder="{{ __('Detailed information shown after opening the subject page') }}">{{ old('full_description', $teaching->full_description ?? '') }}</textarea>
    </div>

    <div class="col-12">
        <div class="card border">
            <div class="card-header"><strong>{{ __('Subject materials') }}</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">{{ __('Video lessons / video links (EN)') }}</label>
                        <textarea name="video_lessons" rows="3" class="form-control" placeholder="{{ __('Enter one video title or URL per line') }}">{{ old('video_lessons', $teaching->video_lessons ?? '') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('Textbooks') }}</label>
                        <input type="file" name="textbook_files[]" class="form-control" accept=".pdf,.doc,.docx" multiple>
                        <div class="form-text">{{ __('You may select multiple files.') }}</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('Books') }}</label>
                        <input type="file" name="book_files[]" class="form-control" accept=".pdf,.doc,.docx" multiple>
                        <div class="form-text">{{ __('You may select multiple files.') }}</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('Presentations') }}</label>
                        <input type="file" name="presentation_files[]" class="form-control" accept=".ppt,.pptx,.pdf" multiple>
                        <div class="form-text">{{ __('You may select multiple files.') }}</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">{{ __('Additional materials') }}</label>
                        <input type="file" name="additional_files[]" class="form-control" multiple>
                        <div class="form-text">{{ __('Additional course-related files.') }}</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">{{ __('Additional material links / notes (EN)') }}</label>
                        <textarea name="additional_material_links" rows="3" class="form-control" placeholder="{{ __('Enter one link or note per line') }}">{{ old('additional_material_links', $teaching->additional_material_links ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('admin.partials.translation-fields', [
        'record' => $teaching ?? null,
        'fields' => [
            'subject_name' => ['Subject name', 'input'],
            'short_description' => ['Short description', 'textarea'],
            'full_description' => ['Detailed subject description', 'textarea'],
            'video_lessons' => ['Video lessons / video links', 'textarea'],
            'additional_material_links' => ['Additional material links / notes', 'textarea'],
        ],
        'automaticFields' => ['subject_name', 'short_description', 'full_description'],
    ])
</div>

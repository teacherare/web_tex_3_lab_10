<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">{{ __('Category') }}</label>
        @php $studentCategory = old('category', $student->category ?? 'bachelor'); @endphp
        <select name="category" class="form-select">
            <option value="bachelor" @selected($studentCategory === 'bachelor')>{{ __('Bachelor') }}</option>
            <option value="master" @selected($studentCategory === 'master')>{{ __('Master') }}</option>
            <option value="other" @selected($studentCategory === 'other')>{{ __('Others') }}</option>
        </select>
    </div>

    <div class="col-md-8">
        <label class="form-label">{{ __('Student name') }}</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $student->name ?? '') }}">
    </div>

    <div class="col-md-6">
        <label class="form-label">{{ __('Card photo') }}</label>
        <input type="file" name="card_photo" class="form-control" accept="image/*">
        <div class="form-text">{{ __('Photo displayed on the public Students card.') }}</div>
        @if(!empty($student->card_photo ?? null))
            <div class="form-text">
                <a href="{{ route('student.photo', ['student' => $student, 'field' => 'card_photo']) }}"
                   target="_blank" rel="noopener noreferrer">{{ __('View current image') }}</a>
            </div>
        @endif
    </div>

    <div class="col-md-6">
        <label class="form-label">{{ __('Profile / shared photo') }}</label>
        <input type="file" name="profile_photo" class="form-control" accept="image/*">
        <div class="form-text">{{ __('Photo shown after opening the student\'s profile.') }}</div>
        @if(!empty($student->profile_photo ?? null))
            <div class="form-text">
                <a href="{{ route('student.photo', ['student' => $student, 'field' => 'profile_photo']) }}"
                   target="_blank" rel="noopener noreferrer">{{ __('View current image') }}</a>
            </div>
        @endif
    </div>

    <div class="col-12">
        <label class="form-label">{{ __('Short text for student card (EN)') }}</label>
        <textarea name="short_description" rows="3" class="form-control" placeholder="{{ __('Short text displayed under the student\'s name on the card') }}">{{ old('short_description', $student->short_description ?? '') }}</textarea>
    </div>

    <div class="col-12">
        <label class="form-label">{{ __('Student profile text (EN)') }}</label>
        <textarea name="profile_description" rows="7" class="form-control" placeholder="{{ __('Detailed text displayed after clicking See profile') }}">{{ old('profile_description', $student->profile_description ?? '') }}</textarea>
    </div>

    @include('admin.partials.translation-fields', [
        'record' => $student ?? null,
        'fields' => [
            'short_description' => ['Short text for student card', 'textarea'],
            'profile_description' => ['Student profile text', 'textarea'],
        ],
        'automaticFields' => ['short_description', 'profile_description'],
    ])
</div>

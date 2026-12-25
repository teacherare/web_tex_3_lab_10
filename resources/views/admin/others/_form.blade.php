@include('admin.partials.ai-autofill-modal', [
    'modalId' => 'other-ai-autofill-modal',
    'url' => route('admin.ai-autofill.extract', 'others'),
    'title' => __('AI-assisted other autofill'),
    'placeholder' => __('Paste other content details here'),
    'fields' => [
        'category' => __('Category'),
        'title' => __('Title (EN)'),
        'event_date' => __('Date'),
        'description' => __('Description (EN)'),
        'translations.uz.title' => __('Title (UZ)'),
        'translations.uz.description' => __('Description (UZ)'),
    ],
])

<div class="row g-3">
    <div class="col-md-4"><label class="form-label">{{ __('Category') }}</label>@php $otherCategory = old('category', $other->category ?? 'interest'); @endphp
        <select name="category" class="form-select">
            <option value="family" @selected($otherCategory === 'family')>{{ __('Family') }}</option>
            <option value="achievement" @selected($otherCategory === 'achievement')>{{ __('Achievement') }}</option>
            <option value="interest" @selected($otherCategory === 'interest')>{{ __('Interest') }}</option>
        </select></div>
    <div class="col-md-8"><label class="form-label">{{ __('Title (EN)') }}</label><input type="text" name="title" class="form-control" value="{{ old('title', $other->title ?? '') }}"></div>
    <div class="col-md-4"><label class="form-label">{{ __('Date') }}</label><input type="date" name="event_date" class="form-control" value="{{ old('event_date', ($other->event_date ?? null)?->format('Y-m-d') ?? '') }}"></div>
    <div class="col-md-8"><label class="form-label">{{ __('Image') }}</label><input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
        @if(!empty($other->image ?? null))
            <img src="{{ asset('storage/' . $other->image) }}" alt="{{ __('Current image') }}" class="img-thumbnail mt-2" width="120">
        @endif</div>
    <div class="col-12"><label class="form-label">{{ __('Description (EN)') }}</label><textarea name="description" rows="5" class="form-control">{{ old('description', $other->description ?? '') }}</textarea></div>

    @include('admin.partials.translation-fields', [
        'record' => $other ?? null,
        'fields' => [
            'title' => ['Title', 'input'],
            'description' => ['Description', 'textarea'],
        ],
        'automaticFields' => ['title', 'description'],
        'excludeCategory' => 'family',
    ])
</div>
